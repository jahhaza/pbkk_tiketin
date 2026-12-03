<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\BookingSeatModel;
use App\Models\EventScheduleModel;
use App\Models\VenueHallModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Database\BaseConnection;
use Config\Tiketin;
use RuntimeException;
use Throwable;

/**
 * Logika pemesanan (PRD 4.4, 8.4, 11.1, 11.2).
 *
 * Stok: Available = Quota - Reserved Qty - Sold Qty.
 * Reservasi dilakukan dengan UPDATE bersyarat (atomik) di dalam database transaction,
 * sehingga dua pemesan bersamaan tidak dapat menyebabkan overselling.
 */
class BookingService
{
    protected BaseConnection $db;
    protected Tiketin $config;

    public function __construct(?BaseConnection $db = null, ?Tiketin $config = null)
    {
        $this->db     = $db ?? db_connect();
        $this->config = $config ?? config('Tiketin');
    }

    // ------------------------------------------------------------------
    // Fungsi murni (mudah di-unit-test)
    // ------------------------------------------------------------------

    /** Available = Quota - Reserved - Sold (tidak pernah negatif). */
    public static function available(int $quota, int $reserved, int $sold): int
    {
        return max(0, $quota - $reserved - $sold);
    }

    /**
     * Total = (Harga x Quantity) + Admin Fee - Discount.
     *
     * @param list<array{price: float|int|string, quantity: int}> $lines
     *
     * @return array{subtotal: float, admin_fee: float, discount: float, total: float}
     */
    public static function calculateTotal(array $lines, float $adminFee = 0, float $discount = 0): array
    {
        $subtotal = 0.0;
        foreach ($lines as $line) {
            $subtotal += (float) $line['price'] * (int) $line['quantity'];
        }
        $total = max(0, $subtotal + $adminFee - $discount);

        return [
            'subtotal'  => round($subtotal, 2),
            'admin_fee' => round($adminFee, 2),
            'discount'  => round($discount, 2),
            'total'     => round($total, 2),
        ];
    }

    public static function generateCode(): string
    {
        return 'TKT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    // ------------------------------------------------------------------
    // Pembuatan booking + reservasi stok
    // ------------------------------------------------------------------

    /**
     * @param array<int,int> $quantities  [ticket_category_id => qty]
     * @param array{name:string,email:string,phone?:string} $customer
     * @param array<int,list<array{name:string,email?:string}>> $attendees [ticket_category_id => peserta]
     *
     * @throws RuntimeException jika validasi gagal / stok tidak cukup
     */
    public function create(int $userId, int $eventId, array $quantities, array $customer, array $attendees = []): array
    {
        $event = (new EventModel())->where('status', 'published')->find($eventId);
        if (! $event) {
            throw new RuntimeException('Event tidak tersedia.');
        }
        if (strtotime($event['event_date'] . ' ' . $event['start_time']) < time()) {
            throw new RuntimeException('Event sudah berlangsung atau berakhir.');
        }

        $quantities = array_filter(array_map('intval', $quantities), static fn ($q) => $q > 0);
        if ($quantities === []) {
            throw new RuntimeException('Pilih minimal satu tiket.');
        }

        $ticketModel = new TicketCategoryModel();
        $lines       = [];
        foreach ($quantities as $ticketId => $qty) {
            $t = $ticketModel->find((int) $ticketId);
            if (! $t || (int) $t['event_id'] !== $eventId) {
                throw new RuntimeException('Kategori tiket tidak valid.');
            }
            if (! TicketCategoryModel::isOnSale($t)) {
                throw new RuntimeException("Tiket {$t['ticket_name']} sedang tidak dijual.");
            }
            if ($qty > (int) $t['max_per_order']) {
                throw new RuntimeException("Maksimal pembelian {$t['ticket_name']} adalah {$t['max_per_order']} tiket per pesanan.");
            }
            $lines[] = ['ticket' => $t, 'price' => $t['price'], 'quantity' => $qty];
        }

        $totals    = self::calculateTotal($lines, (float) $this->config->adminFee, 0);
        $expiredAt = date('Y-m-d H:i:s', time() + $this->config->bookingTimeoutMinutes * 60);

        $this->db->transBegin();

        try {
            // Reservasi stok atomik (FR-024: berhenti saat kuota habis).
            foreach ($lines as $line) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = reserved_qty + ?, updated_at = ' . db_now() . '
                     WHERE id = ? AND status = \'active\' AND deleted_at IS NULL
                       AND (quota - reserved_qty - sold_qty) >= ?',
                    [$line['quantity'], $line['ticket']['id'], $line['quantity']]
                );
                if ($this->db->affectedRows() !== 1) {
                    throw new RuntimeException("Maaf, stok tiket {$line['ticket']['ticket_name']} tidak mencukupi.");
                }
            }

            $bookingModel = new BookingModel();
            $code         = self::generateCode();
            while ($bookingModel->where('booking_code', $code)->countAllResults() > 0) {
                $code = self::generateCode();
            }

            $bookingId = $bookingModel->insert([
                'booking_code'   => $code,
                'user_id'        => $userId,
                'event_id'       => $eventId,
                'booking_date'   => date('Y-m-d H:i:s'),
                'customer_name'  => $customer['name'],
                'customer_email' => strtolower($customer['email']),
                'customer_phone' => $customer['phone'] ?? null,
                'subtotal'       => $totals['subtotal'],
                'admin_fee'      => $totals['admin_fee'],
                'discount'       => $totals['discount'],
                'total_amount'   => $totals['total'],
                'status'         => 'pending',
                'expired_at'     => $expiredAt,
            ], true);

            $itemModel = new BookingItemModel();
            foreach ($lines as $line) {
                $tid  = (int) $line['ticket']['id'];
                $list = [];
                for ($i = 0; $i < $line['quantity']; $i++) {
                    $name   = trim($attendees[$tid][$i]['name'] ?? '') ?: $customer['name'];
                    $email  = trim($attendees[$tid][$i]['email'] ?? '') ?: $customer['email'];
                    $list[] = ['name' => mb_substr($name, 0, 100), 'email' => mb_substr(strtolower($email), 0, 150)];
                }
                // Snapshot harga & nama tiket saat transaksi dibuat (PRD 8.3).
                $itemModel->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $tid,
                    'ticket_name'        => $line['ticket']['ticket_name'],
                    'quantity'           => $line['quantity'],
                    'unit_price'         => $line['price'],
                    'subtotal'           => (float) $line['price'] * $line['quantity'],
                    'attendees'          => json_encode($list),
                ]);
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Gagal menyimpan pemesanan.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            log_message('error', 'Booking gagal: ' . $e->getMessage());

            throw new RuntimeException('Terjadi kesalahan saat memproses pemesanan. Silakan coba lagi.');
        }

        log_activity('booking.create', "Booking {$code} dibuat, total " . rupiah($totals['total']), $userId);

        return (new BookingModel())->find($bookingId);
    }

    // ------------------------------------------------------------------
    // Pemesanan per jadwal (sesi) – dengan atau tanpa pilih kursi
    // ------------------------------------------------------------------

    /** Batas kursi per transaksi untuk jadwal dengan pilih kursi. */
    public const MAX_SEATS_PER_ORDER = 10;

    /**
     * Buat booking untuk satu jadwal.
     * - seating "reserved": $seats berisi label kursi (A1, A2, ...); kategori tiket ditentukan dari zona kursi.
     * - seating "free"    : $quantities [ticket_category_id => qty] seperti alur lama.
     *
     * @param list<string>   $seats
     * @param array<int,int> $quantities
     */
    public function createForSchedule(int $userId, int $scheduleId, array $seats, array $quantities, array $customer, array $attendees = []): array
    {
        $schedule = (new EventScheduleModel())->withDetails()->where('event_schedules.id', $scheduleId)->first();
        if (! $schedule || $schedule['status'] !== 'active') {
            throw new RuntimeException('Jadwal tidak tersedia.');
        }
        $event = (new EventModel())->where('status', 'published')->find((int) $schedule['event_id']);
        if (! $event) {
            throw new RuntimeException('Event tidak tersedia.');
        }
        if (strtotime($schedule['show_date'] . ' ' . $schedule['start_time']) < time()) {
            throw new RuntimeException('Jadwal ini sudah dimulai atau berakhir.');
        }

        $ticketModel = new TicketCategoryModel();
        $categories  = [];
        foreach ($ticketModel->forSchedule($scheduleId) as $t) {
            $categories[(int) $t['id']] = $t;
        }

        $seatByTicket = [];
        if ($schedule['seating'] === 'reserved') {
            $hall = $schedule['hall_id'] ? (new VenueHallModel())->find((int) $schedule['hall_id']) : null;
            $map  = SeatMapService::seats(SeatMapService::decode($hall['seat_map'] ?? null));
            $seats = array_values(array_unique(array_map(static fn ($s) => strtoupper(trim((string) $s)), $seats)));
            $seats = array_filter($seats, static fn ($s) => $s !== '');
            if ($seats === []) {
                throw new RuntimeException('Pilih minimal satu kursi.');
            }
            if (count($seats) > self::MAX_SEATS_PER_ORDER) {
                throw new RuntimeException('Maksimal ' . self::MAX_SEATS_PER_ORDER . ' kursi per transaksi.');
            }
            $quantities = [];
            foreach ($seats as $label) {
                if (! isset($map[$label])) {
                    throw new RuntimeException("Kursi {$label} tidak tersedia.");
                }
                $ticket = $this->ticketForZone($categories, $map[$label]);
                if (! $ticket) {
                    throw new RuntimeException("Tiket untuk zona {$map[$label]} (kursi {$label}) sedang tidak dijual.");
                }
                $tid                  = (int) $ticket['id'];
                $quantities[$tid]     = ($quantities[$tid] ?? 0) + 1;
                $seatByTicket[$tid][] = $label;
            }
        }

        $quantities = array_filter(array_map('intval', $quantities), static fn ($q) => $q > 0);
        if ($quantities === []) {
            throw new RuntimeException('Pilih minimal satu tiket.');
        }

        $lines = [];
        foreach ($quantities as $ticketId => $qty) {
            $t = $categories[(int) $ticketId] ?? null;
            if (! $t) {
                throw new RuntimeException('Kategori tiket tidak valid.');
            }
            if (! TicketCategoryModel::isOnSale($t)) {
                throw new RuntimeException("Tiket {$t['ticket_name']} sedang tidak dijual.");
            }
            if ($qty > (int) $t['max_per_order'] && $schedule['seating'] !== 'reserved') {
                throw new RuntimeException("Maksimal pembelian {$t['ticket_name']} adalah {$t['max_per_order']} tiket per pesanan.");
            }
            $lines[] = ['ticket' => $t, 'price' => $t['price'], 'quantity' => $qty, 'seats' => $seatByTicket[(int) $ticketId] ?? []];
        }

        $totals    = self::calculateTotal($lines, (float) $this->config->adminFee, 0);
        $expiredAt = date('Y-m-d H:i:s', time() + $this->config->bookingTimeoutMinutes * 60);
        $allSeats  = array_merge(...array_values($seatByTicket ?: [[]]));

        $this->db->transBegin();

        try {
            // Kursi sudah diambil orang lain?
            if ($allSeats !== []) {
                $taken = $this->db->table('booking_seats')->select('seat_label')
                    ->where('schedule_id', $scheduleId)->whereIn('seat_label', $allSeats)->get()->getResultArray();
                if ($taken) {
                    throw new RuntimeException('Kursi ' . implode(', ', array_column($taken, 'seat_label')) . ' baru saja dipesan orang lain. Silakan pilih kursi lain.');
                }
            }

            foreach ($lines as $line) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = reserved_qty + ?, updated_at = ' . db_now() . '
                     WHERE id = ? AND status = \'active\' AND deleted_at IS NULL
                       AND (quota - reserved_qty - sold_qty) >= ?',
                    [$line['quantity'], $line['ticket']['id'], $line['quantity']]
                );
                if ($this->db->affectedRows() !== 1) {
                    throw new RuntimeException("Maaf, tiket {$line['ticket']['ticket_name']} tidak mencukupi.");
                }
            }

            $bookingModel = new BookingModel();
            do {
                $code = self::generateCode();
            } while ($bookingModel->where('booking_code', $code)->countAllResults() > 0);

            $bookingId = $bookingModel->insert([
                'booking_code'   => $code,
                'user_id'        => $userId,
                'event_id'       => (int) $event['id'],
                'schedule_id'    => $scheduleId,
                'booking_date'   => date('Y-m-d H:i:s'),
                'customer_name'  => $customer['name'],
                'customer_email' => strtolower($customer['email']),
                'customer_phone' => $customer['phone'] ?? null,
                'subtotal'       => $totals['subtotal'],
                'admin_fee'      => $totals['admin_fee'],
                'discount'       => 0,
                'total_amount'   => $totals['total'],
                'status'         => 'pending',
                'expired_at'     => $expiredAt,
            ], true);

            $itemModel = new BookingItemModel();
            $seatModel = new BookingSeatModel();
            foreach ($lines as $line) {
                $tid  = (int) $line['ticket']['id'];
                $list = [];
                for ($i = 0; $i < $line['quantity']; $i++) {
                    $name   = trim($attendees[$tid][$i]['name'] ?? '') ?: $customer['name'];
                    $email  = trim($attendees[$tid][$i]['email'] ?? '') ?: $customer['email'];
                    $entry  = ['name' => mb_substr($name, 0, 100), 'email' => mb_substr(strtolower($email), 0, 150)];
                    if (isset($line['seats'][$i])) {
                        $entry['seat'] = $line['seats'][$i];
                    }
                    $list[] = $entry;
                }
                $itemModel->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $tid,
                    'ticket_name'        => $line['ticket']['ticket_name'],
                    'quantity'           => $line['quantity'],
                    'unit_price'         => $line['price'],
                    'subtotal'           => (float) $line['price'] * $line['quantity'],
                    'attendees'          => json_encode($list),
                ]);
                foreach ($line['seats'] as $label) {
                    $seatModel->insert([
                        'booking_id'         => $bookingId,
                        'schedule_id'        => $scheduleId,
                        'ticket_category_id' => $tid,
                        'seat_label'         => $label,
                        'status'             => 'reserved',
                    ]);
                }
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Gagal menyimpan pemesanan.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof RuntimeException && ! $e instanceof \CodeIgniter\Database\Exceptions\DatabaseException) {
                throw $e;
            }
            log_message('error', 'Booking gagal: ' . $e->getMessage());
            if (stripos($e->getMessage(), 'unique') !== false || stripos($e->getMessage(), 'duplicate') !== false) {
                throw new RuntimeException('Kursi yang dipilih baru saja dipesan orang lain. Silakan pilih kursi lain.');
            }

            throw new RuntimeException('Terjadi kesalahan saat memproses pemesanan. Silakan coba lagi.');
        }

        log_activity('booking.create', "Booking {$code} dibuat" . ($allSeats ? ' (kursi ' . implode(', ', $allSeats) . ')' : '') . ', total ' . rupiah($totals['total']), $userId);

        return (new BookingModel())->find($bookingId);
    }

    /** Kategori tiket yang sedang dijual untuk suatu zona (termurah yang masih ada stok). */
    private function ticketForZone(array $categories, string $zone): ?array
    {
        $best = null;
        foreach ($categories as $t) {
            if (strtoupper((string) $t['zone']) !== $zone || ! TicketCategoryModel::isOnSale($t) || (int) $t['available'] <= 0) {
                continue;
            }
            if ($best === null || (float) $t['price'] < (float) $best['price']) {
                $best = $t;
            }
        }

        return $best;
    }

    /** Hitung ulang total booking pending setelah promo diterapkan / dilepas. */
    public function applyDiscount(int $bookingId, float $discount, ?int $promotionId, ?string $promoCode): void
    {
        $booking = (new BookingModel())->find($bookingId);
        $totals  = self::calculateTotal([['price' => $booking['subtotal'], 'quantity' => 1]], (float) $booking['admin_fee'], $discount);
        (new BookingModel())->update($bookingId, [
            'discount'     => $totals['discount'],
            'total_amount' => $totals['total'],
            'promotion_id' => $promotionId,
            'promo_code'   => $promoCode,
        ]);
        // Percobaan pembayaran lama memakai nominal lama -> tutup agar dibuat ulang.
        $this->db->query(
            "UPDATE payments SET payment_status = 'expired', updated_at = " . db_now() . " WHERE booking_id = ? AND payment_status = 'pending'",
            [$bookingId]
        );
    }

    // ------------------------------------------------------------------
    // Pelepasan stok (expired / cancelled)
    // ------------------------------------------------------------------

    /**
     * Batalkan booking pending & kembalikan stok yang direservasi (FR-034).
     * Hanya booking berstatus pending yang dapat dilepas (transisi status sah).
     */
    public function release(int $bookingId, string $newStatus = 'expired'): bool
    {
        if (! in_array($newStatus, ['expired', 'cancelled'], true)) {
            throw new RuntimeException('Status tidak valid.');
        }

        $this->db->transBegin();

        try {
            $this->db->query(
                'UPDATE bookings SET status = ?, updated_at = ' . db_now() . ' WHERE id = ? AND status = \'pending\'',
                [$newStatus, $bookingId]
            );
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return false; // sudah diproses oleh proses lain
            }

            foreach ((new BookingItemModel())->forBooking($bookingId) as $item) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = CASE WHEN reserved_qty > ? THEN reserved_qty - ? ELSE 0 END, updated_at = ' . db_now() . ' WHERE id = ?',
                    [$item['quantity'], $item['quantity'], $item['ticket_category_id']]
                );
            }

            $this->db->query(
                'UPDATE payments SET payment_status = \'expired\', updated_at = ' . db_now() . ' WHERE booking_id = ? AND payment_status = \'pending\'',
                [$bookingId]
            );

            // Lepas kursi agar bisa dipilih pemesan lain.
            $this->db->table('booking_seats')->where('booking_id', $bookingId)->delete();

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Release booking gagal: ' . $e->getMessage());

            return false;
        }

        return true;
    }

    /** Expire semua booking pending yang melewati batas waktu. Mengembalikan jumlah booking. */
    public function expireOverdue(): int
    {
        $rows = (new BookingModel())->select('id, booking_code')
            ->where('status', 'pending')
            ->where('expired_at <', date('Y-m-d H:i:s'))
            ->findAll(500);

        $count = 0;
        foreach ($rows as $row) {
            if ($this->release((int) $row['id'], 'expired')) {
                $count++;
                log_activity('booking.expired', "Booking {$row['booking_code']} kedaluwarsa, stok dilepas.");
            }
        }

        return $count;
    }

    /** Expire satu booking jika sudah lewat batas waktu (dipanggil saat halaman dibuka). */
    public function expireIfOverdue(array $booking): array
    {
        if ($booking['status'] === 'pending' && strtotime($booking['expired_at']) < time()) {
            $this->release((int) $booking['id'], 'expired');
            $booking['status'] = 'expired';
        }

        return $booking;
    }

    // ------------------------------------------------------------------
    // Pembayaran sukses: reserved -> sold
    // ------------------------------------------------------------------

    /**
     * Tandai booking Paid & pindahkan kuantitas reserved -> sold.
     * WAJIB dipanggil di dalam transaksi milik PaymentService.
     *
     * @return string 'paid' | 'already_paid' | 'reclaimed' | 'no_stock'
     */
    public function markPaid(int $bookingId): string
    {
        $booking = $this->db->query('SELECT * FROM bookings WHERE id = ?' . db_lock(), [$bookingId])->getRowArray();
        if (! $booking) {
            throw new RuntimeException('Booking tidak ditemukan.');
        }
        if ($booking['status'] === 'paid') {
            return 'already_paid';
        }

        $items = (new BookingItemModel())->forBooking($bookingId);

        if ($booking['status'] === 'pending') {
            foreach ($items as $item) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = CASE WHEN reserved_qty > ? THEN reserved_qty - ? ELSE 0 END, sold_qty = sold_qty + ?, updated_at = ' . db_now() . ' WHERE id = ?',
                    [$item['quantity'], $item['quantity'], $item['quantity'], $item['ticket_category_id']]
                );
            }
            $result = 'paid';
        } else {
            // Pembayaran masuk setelah booking expired: coba klaim ulang stok.
            foreach ($items as $item) {
                $this->db->query(
                    'UPDATE ticket_categories SET sold_qty = sold_qty + ?, updated_at = ' . db_now() . '
                     WHERE id = ? AND (quota - reserved_qty - sold_qty) >= ?',
                    [$item['quantity'], $item['ticket_category_id'], $item['quantity']]
                );
                if ($this->db->affectedRows() !== 1) {
                    throw new RuntimeException('no_stock');
                }
            }
            // Klaim ulang kursi (bila jadwal memakai pilih kursi).
            foreach ($items as $item) {
                foreach (json_decode((string) $item['attendees'], true) ?: [] as $att) {
                    if (empty($att['seat'])) {
                        continue;
                    }
                    $taken = $this->db->table('booking_seats')->where('schedule_id', $booking['schedule_id'])
                        ->where('seat_label', $att['seat'])->countAllResults();
                    if ($taken > 0) {
                        throw new RuntimeException('no_stock');
                    }
                    $this->db->table('booking_seats')->insert([
                        'booking_id' => $bookingId, 'schedule_id' => $booking['schedule_id'],
                        'ticket_category_id' => $item['ticket_category_id'], 'seat_label' => $att['seat'],
                        'status' => 'sold', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
            $result = 'reclaimed';
        }

        $this->db->query("UPDATE booking_seats SET status = 'sold', updated_at = " . db_now() . " WHERE booking_id = ?", [$bookingId]);
        if (! empty($booking['promotion_id'])) {
            $this->db->query('UPDATE promotions SET used_count = used_count + 1 WHERE id = ?', [$booking['promotion_id']]);
        }

        $this->db->query(
            'UPDATE bookings SET status = \'paid\', paid_at = ' . db_now() . ', updated_at = ' . db_now() . ' WHERE id = ?',
            [$bookingId]
        );

        return $result;
    }
}
