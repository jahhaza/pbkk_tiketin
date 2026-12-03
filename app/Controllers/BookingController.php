<?php

namespace App\Controllers;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\BookingSeatModel;
use App\Models\EventScheduleModel;
use App\Models\PromotionModel;
use App\Models\VenueHallModel;
use App\Services\PromoService;
use App\Services\SeatMapService;
use App\Services\CatalogService;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use App\Services\PdfService;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

/** FR-026 s.d. FR-035: checkout, pembuatan booking, riwayat, detail. */
class BookingController extends BaseController
{
    /** Halaman checkout: pilih kategori, jumlah, isi data pemesan/peserta. */
    public function checkout(string $slug)
    {
        $event = (new EventModel())->findPublishedBySlug($slug);
        if (! $event) {
            throw PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }
        $tickets = (new TicketCategoryModel())->forEvent((int) $event['id'], true);
        foreach ($tickets as &$t) {
            $t['on_sale'] = TicketCategoryModel::isOnSale($t);
        }

        return view('bookings/checkout', [
            'title'    => 'Checkout - ' . $event['event_name'],
            'event'    => $event,
            'tickets'  => $tickets,
            'selected' => array_map('intval', (array) $this->request->getGet('qty')),
            'adminFee' => config('Tiketin')->adminFee,
        ]);
    }

    /** Halaman pilih kursi (seating reserved) atau pilih jumlah tiket (bebas duduk) untuk satu jadwal. */
    public function schedule(int $id)
    {
        (new BookingService())->expireOverdue();
        $schedule = (new EventScheduleModel())->withDetails()->where('event_schedules.id', $id)->first();
        $event    = $schedule ? (new EventModel())->withDetails()->where('events.status', 'published')
            ->where('events.id', (int) $schedule['event_id'])->first() : null;
        if (! $schedule || ! $event || $schedule['status'] !== 'active') {
            throw PageNotFoundException::forPageNotFound('Jadwal tidak ditemukan.');
        }
        if (! CatalogService::isBookable($schedule)) {
            return redirect()->to(site_url('events/' . $event['slug'] . '?date=' . $schedule['show_date']))
                ->with('error', 'Jadwal ini sudah tidak dapat dipesan.');
        }

        $tickets = (new TicketCategoryModel())->forSchedule($id);
        foreach ($tickets as &$t) {
            $t['on_sale'] = TicketCategoryModel::isOnSale($t);
        }
        unset($t);

        // Jam lain di venue + hall + tanggal yang sama (ganti jam cepat seperti di aplikasi bioskop).
        $siblings = (new EventScheduleModel())->withDetails()
            ->where('event_schedules.event_id', $schedule['event_id'])->where('event_schedules.venue_id', $schedule['venue_id'])
            ->where('event_schedules.show_date', $schedule['show_date'])->where('event_schedules.status', 'active')
            ->orderBy('event_schedules.start_time')->findAll();

        $data = [
            'title'    => 'Pilih ' . ($schedule['seating'] === 'reserved' ? 'kursi' : 'tiket') . ' – ' . $event['event_name'],
            'event'    => $event,
            'schedule' => $schedule,
            'tickets'  => $tickets,
            'siblings' => $siblings,
            'adminFee' => config('Tiketin')->adminFee,
            'hideBottomNav' => true,
        ];

        if ($schedule['seating'] === 'reserved') {
            $hall          = (new VenueHallModel())->find((int) $schedule['hall_id']);
            $data['map']   = SeatMapService::decode($hall['seat_map'] ?? null);
            $data['taken'] = (new BookingSeatModel())->takenLabels($id);
            // Harga per zona = kategori yang sedang dijual (termurah yang masih ada stok)
            $zones = [];
            foreach ($tickets as $t) {
                $z = strtoupper((string) $t['zone']);
                if ($z === '' || ! $t['on_sale'] || (int) $t['available'] <= 0) {
                    continue;
                }
                if (! isset($zones[$z]) || (float) $t['price'] < (float) $zones[$z]['price']) {
                    $zones[$z] = ['id' => (int) $t['id'], 'name' => $t['ticket_name'], 'price' => (float) $t['price']];
                }
            }
            $data['zonePrices'] = $zones;
            $data['maxSeats']   = BookingService::MAX_SEATS_PER_ORDER;

            return view('bookings/seats', $data);
        }

        return view('bookings/tickets', $data);
    }

    /** POST customer/schedules/{id}: buat booking dari pilihan kursi / jumlah tiket. */
    public function storeSchedule(int $id)
    {
        $rules = [
            'customer_name'  => 'required|min_length[3]|max_length[100]',
            'customer_email' => 'required|valid_email|max_length[150]',
            'customer_phone' => 'required|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'agree'          => 'required',
        ];
        $messages = [
            'agree'          => ['required' => 'Kamu harus menyetujui syarat & ketentuan.'],
            'customer_phone' => ['required' => 'Nomor HP wajib diisi (untuk konfirmasi tiket).', 'regex_match' => 'Format nomor HP tidak valid.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $seats = array_filter(explode(',', (string) $this->request->getPost('seats')));

        try {
            $booking = (new BookingService())->createForSchedule(
                auth_id(),
                $id,
                $seats,
                (array) $this->request->getPost('qty'),
                [
                    'name'  => trim((string) $this->request->getPost('customer_name')),
                    'email' => trim((string) $this->request->getPost('customer_email')),
                    'phone' => trim((string) $this->request->getPost('customer_phone')),
                ],
                (array) $this->request->getPost('attendees')
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        // Simpan no. HP ke profil bila belum ada (memudahkan pemesanan berikutnya).
        if (empty(auth_user()['phone'])) {
            $phone = trim((string) $this->request->getPost('customer_phone'));
            (new \App\Models\UserModel())->update(auth_id(), ['phone' => $phone]);
            session()->set('user', array_merge(auth_user(), ['phone' => $phone]));
        }

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
            ->with('success', 'Kursi/tiket berhasil ditahan. Selesaikan pembayaran sebelum waktu habis.');
    }

    public function applyPromo(string $code)
    {
        $booking = $this->ownedBooking($code);
        $booking = (new BookingService())->expireIfOverdue($booking);

        try {
            $res = (new PromoService())->apply($booking, (string) $this->request->getPost('promo_code'), auth_id());
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Promo ' . $res['promo']['promo_code'] . ' dipakai. Hemat ' . rupiah($res['discount']) . '!');
    }

    public function removePromo(string $code)
    {
        $booking = $this->ownedBooking($code);
        (new PromoService())->remove($booking);

        return redirect()->back()->with('success', 'Promo dilepas.');
    }

    public function store()
    {
        $rules = [
            'event_id'       => 'required|is_natural_no_zero',
            'customer_name'  => 'required|min_length[3]|max_length[100]',
            'customer_email' => 'required|valid_email|max_length[150]',
            'customer_phone' => 'required|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'agree'          => 'required',
        ];
        if (! $this->validate($rules, ['agree' => ['required' => 'Anda harus menyetujui syarat & ketentuan.']])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $booking = (new BookingService())->create(
                auth_id(),
                (int) $this->request->getPost('event_id'),
                (array) $this->request->getPost('qty'),
                [
                    'name'  => trim((string) $this->request->getPost('customer_name')),
                    'email' => trim((string) $this->request->getPost('customer_email')),
                    'phone' => trim((string) $this->request->getPost('customer_phone')),
                ],
                (array) $this->request->getPost('attendees')
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
            ->with('success', 'Booking berhasil dibuat. Selesaikan pembayaran sebelum batas waktu.');
    }

    /** FR-035: Pesanan Saya – tab Berlangsung / Riwayat. */
    public function index()
    {
        (new BookingService())->expireOverdue();
        $tab   = $this->request->getGet('tab') === 'history' ? 'history' : 'active';
        $model = (new BookingModel())->withEvent()->where('bookings.user_id', auth_id());
        $today = date('Y-m-d');
        if ($tab === 'active') {
            $model->groupStart()
                ->where('bookings.status', 'pending')
                ->orGroupStart()->where('bookings.status', 'paid')->where('COALESCE(es.show_date, events.event_date) >= ' . db_connect()->escape($today), null, false)->groupEnd()
            ->groupEnd();
        } else {
            $model->groupStart()
                ->whereIn('bookings.status', ['expired', 'cancelled', 'refunded'])
                ->orGroupStart()->where('bookings.status', 'paid')->where('COALESCE(es.show_date, events.event_date) < ' . db_connect()->escape($today), null, false)->groupEnd()
            ->groupEnd();
        }

        return view('bookings/index', [
            'title'    => 'Pesanan Saya',
            'bookings' => $model->orderBy('bookings.id', 'DESC')->paginate(15),
            'pager'    => $model->pager,
            'tab'      => $tab,
        ]);
    }

    public function show(string $code)
    {
        $booking = $this->ownedBooking($code);
        $booking = (new BookingService())->expireIfOverdue($booking);

        return view('bookings/show', [
            'title'    => $booking['status'] === 'pending' ? 'Ringkasan & Pembayaran' : 'Detail Pesanan',
            'booking'  => $booking,
            'items'    => (new BookingItemModel())->forBooking((int) $booking['id']),
            'payments' => (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll(),
            'tickets'  => (new TicketService())->ticketsForBooking((int) $booking['id']),
            'methods'  => config('Tiketin')->paymentMethods,
            'seats'    => (new BookingSeatModel())->forBooking((int) $booking['id']),
            'promos'   => $booking['status'] === 'pending' ? (new PromotionModel())->running()
                ->groupStart()->where('event_id', null)->orWhere('event_id', $booking['event_id'])->groupEnd()
                ->where('min_purchase <=', $booking['subtotal'])->findAll(10) : [],
            'gateway'  => config('Tiketin')->paymentGateway,
        ]);
    }

    public function cancel(string $code)
    {
        $booking = $this->ownedBooking($code);
        if ((new BookingService())->release((int) $booking['id'], 'cancelled')) {
            log_activity('booking.cancel', "Booking {$code} dibatalkan oleh customer");

            return redirect()->back()->with('success', 'Booking dibatalkan dan stok tiket dikembalikan.');
        }

        return redirect()->back()->with('error', 'Booking tidak dapat dibatalkan.');
    }

    /** FR-044: bukti transaksi (PDF). */
    public function receipt(string $code)
    {
        $booking = $this->ownedBooking($code);
        if ($booking['status'] !== 'paid') {
            return redirect()->back()->with('error', 'Bukti transaksi tersedia setelah pembayaran lunas.');
        }
        $payment = (new PaymentModel())->where('booking_id', $booking['id'])->where('payment_status', 'paid')->first();
        $html    = view('bookings/receipt_pdf', [
            'booking' => $booking,
            'items'   => (new BookingItemModel())->forBooking((int) $booking['id']),
            'payment' => $payment,
            'methods' => config('Tiketin')->paymentMethods,
        ]);

        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="Bukti-' . $code . '.pdf"')
            ->setBody((new PdfService())->render($html));
    }

    private function ownedBooking(string $code): array
    {
        $booking = (new BookingModel())->findByCode($code);
        if (! $booking || (int) $booking['user_id'] !== auth_id()) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        return $booking;
    }
}
