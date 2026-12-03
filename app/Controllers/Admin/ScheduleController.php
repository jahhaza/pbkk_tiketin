<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Models\EventScheduleModel;
use App\Models\TicketCategoryModel;
use App\Models\VenueHallModel;
use App\Models\VenueModel;
use App\Services\SeatMapService;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Jadwal tayang/pertunjukan per event: venue + hall + tanggal + jam.
 * Dibuat sekaligus (rentang tanggal x beberapa jam) seperti penjadwalan bioskop,
 * dan setiap jadwal otomatis mendapat kategori tiket per zona kursi.
 */
class ScheduleController extends BaseController
{
    private const MAX_BULK = 300;

    public function new(int $eventId)
    {
        $event = $this->findAccessibleEvent($eventId);

        return view('admin/schedules/form', [
            'title'  => 'Tambah Jadwal',
            'event'  => $event,
            'venues' => $this->venueTree(),
        ]);
    }

    public function create(int $eventId)
    {
        $event = $this->findAccessibleEvent($eventId);
        $post  = $this->request->getPost();

        $rules = [
            'venue_id'      => 'required|is_not_unique[venues.id]',
            'seating'       => 'required|in_list[reserved,free]',
            'date_from'     => 'required|valid_date[Y-m-d]',
            'date_to'       => 'permit_empty|valid_date[Y-m-d]',
            'times'         => 'required|max_length[200]',
            'max_per_order' => 'required|is_natural_no_zero|less_than_equal_to[10]',
            'sale_start'    => 'required',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $venue = (new VenueModel())->find((int) $post['venue_id']);
        $hall  = ! empty($post['hall_id']) ? (new VenueHallModel())->where('venue_id', $venue['id'])->find((int) $post['hall_id']) : null;
        if ($post['seating'] === 'reserved' && (! $hall || ! SeatMapService::decode($hall['seat_map']))) {
            return redirect()->back()->withInput()->with('error', 'Pilih hall yang memiliki denah kursi untuk jadwal dengan pilih kursi.');
        }

        // Jam tayang: "14:00, 16:30 19:00"
        preg_match_all('/\b([01]?\d|2[0-3])[:.]([0-5]\d)\b/', (string) $post['times'], $m, PREG_SET_ORDER);
        $times = array_values(array_unique(array_map(static fn ($x) => sprintf('%02d:%02d', $x[1], $x[2]), $m)));
        sort($times);
        if ($times === []) {
            return redirect()->back()->withInput()->with('error', 'Isi minimal satu jam tayang, mis. 14:00, 19:30.');
        }

        // Tanggal: rentang + filter hari (opsional)
        $from = $post['date_from'];
        $to   = $post['date_to'] ?: $from;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $weekdays = array_map('intval', (array) ($post['weekdays'] ?? []));
        $dates    = [];
        for ($d = strtotime($from); $d <= strtotime($to); $d += 86400) {
            if ($weekdays === [] || in_array((int) date('N', $d), $weekdays, true)) {
                $dates[] = date('Y-m-d', $d);
            }
        }
        if (count($dates) * count($times) > self::MAX_BULK) {
            return redirect()->back()->withInput()->with('error', 'Maksimal ' . self::MAX_BULK . ' jadwal per sekali simpan.');
        }

        // Harga
        $tickets = [];
        if ($post['seating'] === 'reserved') {
            $counts = SeatMapService::zoneCounts(SeatMapService::decode($hall['seat_map']));
            foreach ($counts as $zone => $qty) {
                $price = $post['zone_price'][$zone] ?? '';
                if ($price === '' || ! is_numeric($price)) {
                    continue; // zona tidak dijual
                }
                $name      = trim((string) ($post['zone_name'][$zone] ?? '')) ?: $zone;
                $tickets[] = ['ticket_name' => $name, 'zone' => $zone, 'price' => max(0, (float) $price), 'quota' => $qty, 'description' => "Kursi zona {$zone} (pilih kursi)"];
            }
        } else {
            foreach ((array) ($post['tickets'] ?? []) as $t) {
                if (trim((string) ($t['name'] ?? '')) === '' || ! is_numeric($t['price'] ?? null) || (int) ($t['quota'] ?? 0) < 1) {
                    continue;
                }
                $tickets[] = ['ticket_name' => trim($t['name']), 'zone' => null, 'price' => max(0, (float) $t['price']), 'quota' => (int) $t['quota'], 'description' => trim((string) ($t['desc'] ?? '')) ?: null];
            }
        }
        if ($tickets === []) {
            return redirect()->back()->withInput()->with('error', 'Isi harga minimal satu zona / kategori tiket.');
        }

        $duration  = max(0, (int) ($post['duration'] ?? 0) ?: (int) $event['duration_minutes']);
        $saleStart = date('Y-m-d H:i:s', strtotime((string) $post['sale_start']));
        $saleEndOffset = max(0, (int) ($post['sale_end_offset'] ?? 0));

        $db = db_connect();
        $db->transStart();
        $scheduleModel = new EventScheduleModel();
        $ticketModel   = new TicketCategoryModel();
        $created       = 0;
        $skipped       = 0;
        foreach ($dates as $date) {
            foreach ($times as $time) {
                $exists = $scheduleModel->where('event_id', $eventId)->where('venue_id', $venue['id'])
                    ->where('hall_id', $hall['id'] ?? null)->where('show_date', $date)->where('start_time', $time . ':00')->countAllResults();
                if ($exists) {
                    $skipped++;
                    continue;
                }
                $startTs = strtotime("{$date} {$time}");
                $sid     = $scheduleModel->insert([
                    'event_id'   => $eventId,
                    'venue_id'   => $venue['id'],
                    'hall_id'    => $hall['id'] ?? null,
                    'show_date'  => $date,
                    'start_time' => $time . ':00',
                    'end_time'   => $duration ? date('H:i:s', $startTs + $duration * 60) : null,
                    'seating'    => $post['seating'],
                    'status'     => 'active',
                ], true);
                $saleEnd = date('Y-m-d H:i:s', $startTs - $saleEndOffset * 60);
                foreach ($tickets as $t) {
                    $ticketModel->insert($t + [
                        'event_id' => $eventId, 'schedule_id' => $sid, 'reserved_qty' => 0, 'sold_qty' => 0,
                        'max_per_order' => (int) $post['max_per_order'],
                        'sale_start' => min($saleStart, $saleEnd), 'sale_end' => $saleEnd, 'status' => 'active',
                    ]);
                }
                $created++;
            }
        }
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan jadwal.');
        }

        (new EventModel())->syncFromSchedules($eventId);
        log_activity('schedule.create', "Menambah {$created} jadwal untuk {$event['event_name']} di {$venue['name']}");

        return redirect()->to(site_url("admin/events/{$eventId}#schedules"))
            ->with('success', "{$created} jadwal dibuat" . ($skipped ? ", {$skipped} dilewati karena sudah ada" : '') . '.');
    }

    public function status(int $id)
    {
        $s      = $this->findSchedule($id);
        $status = $this->request->getPost('status') === 'cancelled' ? 'cancelled' : 'active';
        (new EventScheduleModel())->update($id, ['status' => $status]);
        // Jadwal batal: hentikan penjualan seluruh kategorinya.
        db_connect()->table('ticket_categories')->where('schedule_id', $id)->update(['status' => $status === 'active' ? 'active' : 'inactive']);
        (new EventModel())->syncFromSchedules((int) $s['event_id']);
        log_activity('schedule.status', "Jadwal #{$id} ({$s['show_date']} {$s['start_time']}) menjadi {$status}");

        $paid = $this->paidBookings($id);
        $msg  = $status === 'cancelled'
            ? 'Jadwal dibatalkan dan penjualan dihentikan.' . ($paid ? " Ada {$paid} pesanan lunas — lakukan refund/penjadwalan ulang ke pembeli." : '')
            : 'Jadwal diaktifkan kembali.';

        return redirect()->to(site_url("admin/events/{$s['event_id']}#schedules"))->with($paid && $status === 'cancelled' ? 'error' : 'success', $msg);
    }

    public function delete(int $id)
    {
        $s = $this->findSchedule($id);
        $used = db_connect()->table('bookings')->where('schedule_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', 'Jadwal sudah memiliki pesanan, tidak dapat dihapus. Batalkan jadwal sebagai gantinya.');
        }
        (new TicketCategoryModel())->where('schedule_id', $id)->delete();
        (new EventScheduleModel())->delete($id);
        (new EventModel())->syncFromSchedules((int) $s['event_id']);

        return redirect()->to(site_url("admin/events/{$s['event_id']}#schedules"))->with('success', 'Jadwal dihapus.');
    }

    // ------------------------------------------------------------------

    private function paidBookings(int $scheduleId): int
    {
        return db_connect()->table('bookings')->where('schedule_id', $scheduleId)->where('status', 'paid')->countAllResults();
    }

    private function findSchedule(int $id): array
    {
        $s = (new EventScheduleModel())->find($id);
        if (! $s || ! $this->canAccessEvent((int) $s['event_id'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $s;
    }

    /** Venue aktif + hall + zona kursi (untuk form, dirender sebagai JSON). */
    private function venueTree(): array
    {
        $venues = (new VenueModel())->withCity()->where('venues.status', 'active')->orderBy('cities.sort_order')->orderBy('venues.name')->findAll();
        $halls  = (new VenueHallModel())->where('status', 'active')->orderBy('name')->findAll();
        $by     = [];
        foreach ($halls as $h) {
            $map = SeatMapService::decode($h['seat_map']);
            $by[$h['venue_id']][] = [
                'id' => (int) $h['id'], 'name' => $h['hall_type'] . ' · ' . $h['name'], 'capacity' => (int) $h['capacity'],
                'zones' => array_map(static fn ($code, $n) => ['code' => $code, 'seats' => $n, 'color' => $map['zones'][$code]['color'] ?? '#94A3B8'],
                    array_keys(SeatMapService::zoneCounts($map)), SeatMapService::zoneCounts($map)),
            ];
        }

        return array_map(static fn ($v) => ['id' => (int) $v['id'], 'name' => $v['name'], 'city' => $v['city_name'], 'halls' => $by[$v['id']] ?? []], $venues);
    }
}
