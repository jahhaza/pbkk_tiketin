<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\CheckInModel;
use App\Models\ETicketModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Penerbitan e-ticket (PRD 4.6) dan validasi check-in QR Code (PRD 4.7, 11.4).
 */
class TicketService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function generateTicketCode(): string
    {
        return 'TIX-' . strtoupper(bin2hex(random_bytes(5)));
    }

    /** Token QR acak 48 karakter hex (192 bit) - sulit ditebak. */
    public static function generateQrToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    /**
     * Terbitkan e-ticket untuk booking yang sudah Paid (FR-045, FR-046).
     * Idempoten: jika e-ticket sudah ada, tidak membuat ulang.
     *
     * @return int jumlah tiket baru yang diterbitkan
     */
    public function issueForBooking(int $bookingId): int
    {
        $model  = new ETicketModel();
        $issued = 0;

        foreach ((new BookingItemModel())->forBooking($bookingId) as $item) {
            $existing = $model->where('booking_item_id', $item['id'])->countAllResults();
            if ($existing >= (int) $item['quantity']) {
                continue;
            }
            $attendees = json_decode((string) $item['attendees'], true) ?: [];

            for ($i = $existing; $i < (int) $item['quantity']; $i++) {
                $model->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => self::generateTicketCode(),
                    'attendee_name'   => $attendees[$i]['name'] ?? 'Peserta',
                    'attendee_email'  => $attendees[$i]['email'] ?? '',
                    'qr_token'        => self::generateQrToken(),
                    'status'          => 'valid',
                    'seat_label'      => $attendees[$i]['seat'] ?? null,
                    'issued_at'       => date('Y-m-d H:i:s'),
                ]);
                $issued++;
            }
        }

        return $issued;
    }

    /** Tiket milik booking (dengan detail). */
    public function ticketsForBooking(int $bookingId): array
    {
        return (new ETicketModel())->withDetails()->where('booking_items.booking_id', $bookingId)
            ->orderBy('e_tickets.seat_label')->orderBy('e_tickets.id')->findAll();
    }

    /** FR-050: kirim e-ticket via email (opsional, sesuai konfigurasi). */
    public function sendEmail(int $bookingId): bool
    {
        $booking = (new BookingModel())->withEvent()->where('bookings.id', $bookingId)->first();
        if (! $booking) {
            return false;
        }

        try {
            $tickets = $this->ticketsForBooking($bookingId);
            $pdf     = (new PdfService())->ticketsPdf($tickets);
            $email   = service('email');
            $email->setTo($booking['customer_email']);
            $email->setSubject('E-Ticket ' . $booking['event_name'] . ' - ' . $booking['booking_code']);
            $email->setMessage(view('emails/eticket', ['booking' => $booking, 'tickets' => $tickets]));
            $email->attach($pdf, 'attachment', 'E-Ticket-' . $booking['booking_code'] . '.pdf', 'application/pdf');
            $ok = $email->send(false);
            if (! $ok) {
                log_message('error', 'Email e-ticket gagal: ' . $email->printDebugger(['headers']));
            }

            return $ok;
        } catch (Throwable $e) {
            log_message('error', 'Email e-ticket gagal: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Validasi QR saat check-in (FR-053 s.d. FR-059).
     * Check-in atomik: UPDATE ... WHERE status = 'valid' sehingga dua petugas
     * yang memindai bersamaan tidak dapat sama-sama berhasil.
     *
     * @return array{ok: bool, code: string, message: string, ticket?: array, checked_at?: string}
     */
    public function checkIn(string $qrToken, int $eventId, int $officerId): array
    {
        $qrToken = strtolower(trim($qrToken));
        if (! preg_match('/^[a-f0-9]{48}$/', $qrToken)) {
            return ['ok' => false, 'code' => 'invalid', 'message' => 'QR Code tidak dikenali / bukan tiket TIKETIN.'];
        }

        $ticket = (new ETicketModel())->withDetails()->where('e_tickets.qr_token', $qrToken)->first();
        if (! $ticket) {
            return ['ok' => false, 'code' => 'not_found', 'message' => 'Tiket tidak ditemukan. Kemungkinan tiket palsu.'];
        }

        $reject = function (string $code, string $message) use ($ticket, $eventId, $officerId) {
            (new CheckInModel())->insert([
                'e_ticket_id'  => $ticket['id'],
                'event_id'     => $eventId,
                'officer_id'   => $officerId,
                'checkin_time' => date('Y-m-d H:i:s'),
                'status'       => 'rejected',
                'note'         => $message,
            ]);

            return ['ok' => false, 'code' => $code, 'message' => $message, 'ticket' => $ticket];
        };

        if ((int) $ticket['event_id'] !== $eventId) {
            return $reject('wrong_event', 'Tiket ini untuk event lain: ' . $ticket['event_name'] . '.');
        }
        if ($ticket['booking_status'] !== 'paid') {
            return $reject('unpaid', 'Pembayaran tiket belum terverifikasi.');
        }
        if ($ticket['status'] === 'cancelled') {
            return $reject('cancelled', 'Tiket telah dibatalkan.');
        }
        // Tiket berjadwal hanya berlaku pada tanggal sesinya (toleransi sesi lewat tengah malam s.d. 04.00).
        if (! empty($ticket['schedule_id']) && ! empty($ticket['event_date']) && $ticket['status'] === 'valid') {
            $validDates = [date('Y-m-d')];
            if ((int) date('G') < 4) {
                $validDates[] = date('Y-m-d', strtotime('-1 day'));
            }
            if (! in_array($ticket['event_date'], $validDates, true)) {
                return $reject('wrong_date', 'Tiket ini untuk sesi ' . tgl_indo($ticket['event_date'], true) . ' pukul ' . jam($ticket['start_time']) . ', bukan hari ini.');
            }
        }
        if ($ticket['status'] === 'used') {
            return $reject('used', 'Tiket SUDAH DIGUNAKAN pada ' . date('d/m/Y H:i', strtotime($ticket['used_at'])) . '.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $this->db->query(
                "UPDATE e_tickets SET status = 'used', used_at = ?, updated_at = ? WHERE id = ? AND status = 'valid'",
                [$now, $now, $ticket['id']]
            );
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return $reject('used', 'Tiket SUDAH DIGUNAKAN (baru saja divalidasi petugas lain).');
            }
            (new CheckInModel())->insert([
                'e_ticket_id'  => $ticket['id'],
                'event_id'     => $eventId,
                'officer_id'   => $officerId,
                'checkin_time' => $now,
                'status'       => 'success',
            ]);
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Check-in gagal: ' . $e->getMessage());

            return ['ok' => false, 'code' => 'error', 'message' => 'Terjadi kesalahan sistem. Coba pindai ulang.'];
        }

        log_activity('checkin.success', "Check-in tiket {$ticket['ticket_code']} ({$ticket['event_name']})", $officerId);
        $ticket['status']  = 'used';
        $ticket['used_at'] = $now;

        return ['ok' => true, 'code' => 'success', 'message' => 'Check-in berhasil. Silakan masuk.', 'ticket' => $ticket, 'checked_at' => $now];
    }
}
