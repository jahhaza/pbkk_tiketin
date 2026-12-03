<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use CodeIgniter\Database\BaseConnection;
use Config\Tiketin;
use RuntimeException;
use Throwable;

/**
 * Pembayaran (PRD 4.5) dan pemrosesan callback/webhook (PRD 11.5).
 *
 * Alur callback:
 * 1. Simpan log mentah (payment_logs) untuk audit.
 * 2. Verifikasi signature HMAC-SHA256 dari header X-Signature.
 * 3. Cocokkan referensi transaksi & nominal dengan data booking.
 * 4. Pastikan transisi status sah (hanya dari pending).
 * 5. Idempoten: callback berulang tidak menerbitkan tiket ganda.
 *
 * Driver "sandbox" mensimulasikan payment gateway untuk development/UAT.
 * Untuk produksi, ganti createCharge() dengan API gateway resmi (Midtrans/Xendit/dll.)
 * dan sesuaikan parseNotification() dengan format webhook penyedia tersebut.
 */
class PaymentService
{
    public const STATUS_MAP = ['paid', 'failed', 'expired'];

    protected BaseConnection $db;
    protected Tiketin $config;

    public function __construct(?BaseConnection $db = null, ?Tiketin $config = null)
    {
        $this->db     = $db ?? db_connect();
        $this->config = $config ?? config('Tiketin');
    }

    public static function generateReference(): string
    {
        return 'PAY-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    public function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->config->webhookSecret);
    }

    /** FR-037: buat transaksi pembayaran (satu booking dapat beberapa percobaan). */
    public function create(array $booking, string $method): array
    {
        if (! array_key_exists($method, $this->config->paymentMethods)) {
            throw new RuntimeException('Metode pembayaran tidak valid.');
        }
        if ($booking['status'] !== 'pending') {
            throw new RuntimeException('Booking tidak dalam status menunggu pembayaran.');
        }
        if (strtotime($booking['expired_at']) < time()) {
            throw new RuntimeException('Batas waktu pembayaran telah lewat.');
        }

        $model = new PaymentModel();

        // Gunakan ulang percobaan pending dengan metode yang sama (hindari duplikasi).
        $existing = $model->where('booking_id', $booking['id'])
            ->where('payment_method', $method)->where('payment_status', 'pending')->first();
        if ($existing) {
            return $existing;
        }

        $reference = self::generateReference();
        $id        = $model->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => $reference,
            'payment_method'    => $method,
            'payment_code'      => $this->createCharge($method, $reference, (float) $booking['total_amount'], $booking),
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'pending',
            'expired_at'        => $booking['expired_at'],
        ], true);

        log_activity('payment.create', "Pembayaran {$reference} ({$method}) untuk booking {$booking['booking_code']}");

        return $model->find($id);
    }

    /**
     * Instruksi pembayaran dari gateway. Sandbox: nomor VA / string QRIS / nomor rekening tiruan.
     */
    protected function createCharge(string $method, string $reference, float $amount, array $booking = []): string
    {
        if ($this->config->paymentGateway === 'midtrans' && $method !== 'transfer') {
            return $this->midtransSnap($method, $reference, $amount, $booking);
        }

        $digits = substr(preg_replace('/\D/', '', hash('crc32b', $reference) . random_int(100000, 999999)), 0, 10);

        return match (true) {
            str_starts_with($method, 'va_') => '8808' . str_pad($digits, 12, '0', STR_PAD_LEFT),
            $method === 'qris'              => 'QRIS|TIKETIN|' . $reference . '|' . (int) $amount,
            $method === 'transfer'          => 'BCA 1234567890 a.n. PT TIKETIN INDONESIA',
            default                         => strtoupper($method) . '-' . $digits,
        };
    }

    /**
     * Proses notifikasi dari payment gateway (FR-039, FR-040, FR-041).
     *
     * @return array{http: int, result: string}
     */
    public function handleNotification(string $rawBody, ?string $signature): array
    {
        $data  = json_decode($rawBody, true);
        $valid = $signature !== null && $signature !== '' && hash_equals($this->sign($rawBody), $signature);

        return $this->process($rawBody, is_array($data) ? $data : null, $valid);
    }

    /**
     * Notifikasi HTTP dari Midtrans (Payment Notification URL: /webhooks/midtrans).
     * Signature: SHA512(order_id + status_code + gross_amount + ServerKey).
     */
    public function handleMidtrans(string $rawBody): array
    {
        $n     = json_decode($rawBody, true);
        $n     = is_array($n) ? $n : [];
        $valid = $this->config->midtransServerKey !== '' && isset($n['signature_key'], $n['order_id'], $n['status_code'], $n['gross_amount'])
            && hash_equals(
                hash('sha512', $n['order_id'] . $n['status_code'] . $n['gross_amount'] . $this->config->midtransServerKey),
                (string) $n['signature_key']
            );

        $tx     = strtolower((string) ($n['transaction_status'] ?? ''));
        $fraud  = strtolower((string) ($n['fraud_status'] ?? 'accept'));
        $status = match (true) {
            in_array($tx, ['settlement', 'capture'], true) && $fraud !== 'deny' && $fraud !== 'challenge' => 'paid',
            $tx === 'expire'                                                                            => 'expired',
            in_array($tx, ['cancel', 'deny', 'failure'], true) || $fraud === 'deny'                     => 'failed',
            default                                                                                     => 'pending',
        };
        if ($status === 'pending') {
            return ['http' => 200, 'result' => 'ignored_pending'];
        }

        return $this->process($rawBody, [
            'event_id'          => ($n['transaction_id'] ?? 'mid') . ':' . $tx,
            'payment_reference' => $n['order_id'] ?? '',
            'status'            => $status,
            'amount'            => (float) ($n['gross_amount'] ?? -1),
        ], $valid);
    }

    /** Buat transaksi Snap Midtrans; mengembalikan redirect_url halaman pembayaran. */
    protected function midtransSnap(string $method, string $reference, float $amount, array $booking): string
    {
        if ($this->config->midtransServerKey === '') {
            throw new RuntimeException('Payment gateway belum dikonfigurasi (tiketin.midtransServerKey kosong).');
        }
        $channels = [
            'va_bca' => ['bca_va'], 'va_bni' => ['bni_va'], 'va_mandiri' => ['echannel'], 'qris' => ['other_qris'],
            'gopay'  => ['gopay'], 'ovo' => ['other_qris'], 'dana' => ['other_qris'],
        ];
        $minutes = max(1, (int) ceil((strtotime($booking['expired_at'] ?? '+15 minutes') - time()) / 60));
        $body    = [
            'transaction_details' => ['order_id' => $reference, 'gross_amount' => (int) round($amount)],
            'customer_details'    => [
                'first_name' => $booking['customer_name'] ?? '',
                'email'      => $booking['customer_email'] ?? '',
                'phone'      => $booking['customer_phone'] ?? '',
            ],
            'enabled_payments' => $channels[$method] ?? null,
            'expiry'           => ['start_time' => date('Y-m-d H:i:s O'), 'unit' => 'minute', 'duration' => $minutes],
            'callbacks'        => ['finish' => site_url('customer/bookings/' . ($booking['booking_code'] ?? ''))],
        ];
        $body = array_filter($body, static fn ($v) => $v !== null);
        $url  = $this->config->midtransProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        try {
            $res = service('curlrequest')->post($url, [
                'auth'        => [$this->config->midtransServerKey, ''],
                'headers'     => ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
                'body'        => json_encode($body),
                'http_errors' => false,
                'timeout'     => 20,
            ]);
            $json = json_decode($res->getBody(), true);
        } catch (Throwable $e) {
            log_message('error', 'Midtrans Snap gagal: ' . $e->getMessage());

            throw new RuntimeException('Gagal terhubung ke payment gateway. Coba lagi beberapa saat.');
        }
        if (empty($json['redirect_url'])) {
            log_message('error', 'Midtrans Snap error: ' . $res->getBody());

            throw new RuntimeException('Payment gateway menolak transaksi: ' . implode(', ', (array) ($json['error_messages'] ?? ['unknown'])));
        }

        return $json['redirect_url'];
    }

    /** Langkah bersama setelah signature diverifikasi oleh driver masing-masing. */
    protected function process(string $rawBody, ?array $data, bool $valid): array
    {
        $eventId = is_array($data) ? (string) ($data['event_id'] ?? '') : '';

        $logModel = new PaymentLogModel();
        $logId    = $logModel->insert([
            'gateway_event_id' => $eventId !== '' ? mb_substr($eventId, 0, 100) : 'unknown',
            'payload'          => mb_substr($rawBody, 0, 60000),
            'signature_valid'  => $valid ? 1 : 0,
        ], true);

        $finish = static function (int $http, string $result, ?int $paymentId = null) use ($logModel, $logId) {
            $logModel->update($logId, ['result' => $result, 'payment_id' => $paymentId, 'processed_at' => date('Y-m-d H:i:s')]);

            return ['http' => $http, 'result' => $result];
        };

        if (! $valid) {
            return $finish(401, 'invalid_signature');
        }
        if (! is_array($data) || empty($data['payment_reference']) || empty($data['status']) || $eventId === '') {
            return $finish(400, 'invalid_payload');
        }

        // Replay: event_id yang sama sudah pernah diproses sukses -> abaikan.
        $replay = $logModel->where('gateway_event_id', $eventId)->where('id !=', $logId)
            ->whereIn('result', ['paid', 'failed', 'expired', 'duplicate', 'paid_reclaimed'])->countAllResults();
        if ($replay > 0) {
            return $finish(200, 'duplicate');
        }

        $payment = (new PaymentModel())->where('payment_reference', (string) $data['payment_reference'])->first();
        if (! $payment) {
            return $finish(404, 'payment_not_found');
        }
        if (round((float) ($data['amount'] ?? -1), 2) !== round((float) $payment['amount'], 2)) {
            return $finish(422, 'amount_mismatch', (int) $payment['id']);
        }

        $status = strtolower((string) $data['status']);
        if (! in_array($status, self::STATUS_MAP, true)) {
            return $finish(422, 'invalid_status', (int) $payment['id']);
        }

        if ($status === 'paid') {
            $result = $this->markPaid((int) $payment['id']);

            return $finish(200, $result, (int) $payment['id']);
        }

        // failed / expired: hanya dari pending.
        $this->db->query(
            "UPDATE payments SET payment_status = ?, updated_at = " . db_now() . " WHERE id = ? AND payment_status = 'pending'",
            [$status, $payment['id']]
        );

        return $finish(200, $this->db->affectedRows() === 1 ? $status : 'ignored_transition', (int) $payment['id']);
    }

    /**
     * Tandai pembayaran sukses -> booking Paid -> terbitkan e-ticket.
     * Hanya SATU pembayaran sukses yang boleh menyelesaikan booking (PRD 8.3).
     *
     * @return string hasil proses (paid|duplicate|paid_reclaimed|paid_no_stock|already_settled|...)
     */
    public function markPaid(int $paymentId, ?int $verifiedBy = null): string
    {
        $bookingService = new BookingService($this->db, $this->config);
        $ticketService  = new TicketService($this->db);
        $bookingId      = null;

        $this->db->transBegin();

        try {
            $payment = $this->db->query('SELECT * FROM payments WHERE id = ?' . db_lock(), [$paymentId])->getRowArray();
            if (! $payment) {
                $this->db->transRollback();

                return 'payment_not_found';
            }
            if ($payment['payment_status'] === 'paid') {
                $this->db->transRollback();

                return 'duplicate';
            }
            if (! in_array($payment['payment_status'], ['pending', 'expired'], true)) {
                $this->db->transRollback();

                return 'ignored_transition';
            }

            $bookingId = (int) $payment['booking_id'];
            $booking   = $this->db->query('SELECT * FROM bookings WHERE id = ?' . db_lock(), [$bookingId])->getRowArray();

            // Booking sudah dilunasi oleh percobaan pembayaran lain.
            if ($booking['status'] === 'paid') {
                $this->db->query(
                    "UPDATE payments SET payment_status = 'paid', paid_at = " . db_now() . ", verified_by = ?, updated_at = " . db_now() . " WHERE id = ?",
                    [$verifiedBy, $paymentId]
                );
                $this->db->transCommit();
                log_activity('payment.double', "Pembayaran ganda {$payment['payment_reference']} - perlu refund manual.");

                return 'already_settled_refund_required';
            }
            if (in_array($booking['status'], ['cancelled', 'refunded'], true)) {
                $this->db->transRollback();

                return 'booking_closed';
            }

            $this->db->query(
                "UPDATE payments SET payment_status = 'paid', paid_at = " . db_now() . ", verified_by = ?, updated_at = " . db_now() . " WHERE id = ?",
                [$verifiedBy, $paymentId]
            );

            try {
                $bookingResult = $bookingService->markPaid($bookingId);
            } catch (RuntimeException $e) {
                if ($e->getMessage() !== 'no_stock') {
                    throw $e;
                }
                // Dana masuk tetapi stok sudah habis setelah booking expired.
                $this->db->transCommit();
                log_activity('payment.no_stock', "Pembayaran {$payment['payment_reference']} diterima setelah expired, stok habis - perlu refund.");

                return 'paid_no_stock_refund_required';
            }

            $ticketService->issueForBooking($bookingId);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Transaksi database gagal.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'markPaid gagal: ' . $e->getMessage());

            return 'error';
        }

        log_activity(
            $verifiedBy ? 'payment.verify_manual' : 'payment.paid',
            "Pembayaran {$payment['payment_reference']} terverifikasi, booking {$booking['booking_code']} Paid, e-ticket diterbitkan.",
            $verifiedBy
        );

        if ($this->config->sendTicketEmail) {
            $ticketService->sendEmail($bookingId);
        }

        return $bookingResult === 'reclaimed' ? 'paid_reclaimed' : 'paid';
    }

    /** Simulator gateway: buat payload ber-signature lalu proses lewat jalur webhook yang sama. */
    public function simulate(array $payment, string $status): array
    {
        $payload = json_encode([
            'event_id'          => 'sbx_' . bin2hex(random_bytes(8)),
            'payment_reference' => $payment['payment_reference'],
            'status'            => $status,
            'amount'            => (float) $payment['amount'],
            'method'            => $payment['payment_method'],
            'transaction_time'  => date('c'),
        ]);

        return $this->handleNotification($payload, $this->sign($payload));
    }

    /** Batal / tolak pembayaran manual oleh admin. */
    public function reject(int $paymentId): bool
    {
        $this->db->query(
            "UPDATE payments SET payment_status = 'failed', updated_at = " . db_now() . " WHERE id = ? AND payment_status = 'pending'",
            [$paymentId]
        );

        return $this->db->affectedRows() === 1;
    }

    public function findBookingForPayment(array $payment): ?array
    {
        return (new BookingModel())->withEvent()->where('bookings.id', $payment['booking_id'])->first();
    }
}
