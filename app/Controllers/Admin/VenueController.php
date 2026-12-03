<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CityModel;
use App\Models\VenueHallModel;
use App\Models\VenueModel;
use App\Services\SeatMapService;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

/** Venue (gedung/tempat) + hall/studio beserta denah kursinya. Khusus Super Admin. */
class VenueController extends BaseController
{
    public const HALL_TYPES = ['REGULER', 'PREMIERE', 'VIP', 'IMAX', 'OUTDOOR', 'BALLROOM', 'ARENA', 'AUDITORIUM'];

    public function index()
    {
        $cityId = (int) $this->request->getGet('city');
        $q      = trim((string) $this->request->getGet('q'));
        $model  = (new VenueModel())->withCity()
            ->select("(SELECT COUNT(*) FROM venue_halls h WHERE h.venue_id = venues.id AND h.deleted_at IS NULL) AS total_halls,
                (SELECT COUNT(*) FROM event_schedules es WHERE es.venue_id = venues.id AND es.deleted_at IS NULL AND es.status = 'active' AND es.show_date >= " . db_connect()->escape(date('Y-m-d')) . ') AS upcoming', false);
        if ($cityId) {
            $model->where('venues.city_id', $cityId);
        }
        if ($q !== '') {
            $model->groupStart()->like('venues.name', $q)->orLike('venues.address', $q)->groupEnd();
        }

        return view('admin/venues/index', [
            'title'  => 'Venue',
            'venues' => $model->orderBy('cities.sort_order')->orderBy('venues.name')->findAll(),
            'cities' => (new CityModel())->orderBy('sort_order')->orderBy('name')->findAll(),
            'cityId' => $cityId,
            'q'      => $q,
        ]);
    }

    public function new()
    {
        return view('admin/venues/form', [
            'title'  => 'Tambah Venue',
            'venue'  => null,
            'halls'  => [],
            'cities' => (new CityModel())->orderBy('sort_order')->orderBy('name')->findAll(),
        ]);
    }

    public function create()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model = new VenueModel();
        $data  = $this->payload();
        $data['slug'] = $model->uniqueSlug($data['name']);
        $id = $model->insert($data, true);
        log_activity('venue.create', "Menambah venue {$data['name']}");

        return redirect()->to(site_url("admin/venues/{$id}/edit#halls"))->with('success', 'Venue tersimpan. Tambahkan hall/studio beserta denah kursinya.');
    }

    public function edit(int $id)
    {
        $venue = $this->findVenue($id);

        return view('admin/venues/form', [
            'title'  => 'Edit Venue',
            'venue'  => $venue,
            'halls'  => (new VenueHallModel())->forVenue($id),
            'cities' => (new CityModel())->orderBy('sort_order')->orderBy('name')->findAll(),
        ]);
    }

    public function update(int $id)
    {
        $this->findVenue($id);
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model = new VenueModel();
        $data  = $this->payload();
        $data['slug'] = $model->uniqueSlug($data['name'], $id);
        $model->update($id, $data);
        log_activity('venue.update', "Mengubah venue {$data['name']}");

        return redirect()->back()->with('success', 'Venue diperbarui.');
    }

    public function delete(int $id)
    {
        $venue = $this->findVenue($id);
        if ($this->upcomingSchedules('venue_id', $id) > 0) {
            return redirect()->back()->with('error', 'Venue masih memiliki jadwal mendatang. Batalkan/hapus jadwalnya dulu, atau nonaktifkan venue.');
        }
        (new VenueModel())->delete($id);
        log_activity('venue.delete', "Menghapus venue {$venue['name']}");

        return redirect()->to(site_url('admin/venues'))->with('success', 'Venue dihapus.');
    }

    // ----------------------------------------------------------- hall / studio

    public function createHall(int $venueId)
    {
        $this->findVenue($venueId);
        [$data, $error] = $this->hallPayload();
        if ($error) {
            return redirect()->to(site_url("admin/venues/{$venueId}/edit#halls"))->withInput()->with('error', $error);
        }
        (new VenueHallModel())->insert($data + ['venue_id' => $venueId]);

        return redirect()->to(site_url("admin/venues/{$venueId}/edit#halls"))->with('success', "Hall {$data['name']} ditambahkan ({$data['capacity']} kursi).");
    }

    public function updateHall(int $hallId)
    {
        $hall = (new VenueHallModel())->find($hallId) ?? throw PageNotFoundException::forPageNotFound();
        [$data, $error] = $this->hallPayload();
        if ($error) {
            return redirect()->to(site_url("admin/venues/{$hall['venue_id']}/edit#hall-{$hallId}"))->with('error', $error);
        }

        // Kursi yang sudah terjual/ditahan di jadwal mendatang tidak boleh hilang dari denah baru.
        $newSeats = SeatMapService::seats(SeatMapService::decode($data['seat_map']));
        $sold     = db_connect()->table('booking_seats bs')->select('bs.seat_label')
            ->join('event_schedules es', 'es.id = bs.schedule_id')
            ->where('es.hall_id', $hallId)->where('es.show_date >=', date('Y-m-d'))
            ->get()->getResultArray();
        $missing = array_values(array_diff(array_unique(array_column($sold, 'seat_label')), array_keys($newSeats)));
        if ($missing !== []) {
            return redirect()->to(site_url("admin/venues/{$hall['venue_id']}/edit#hall-{$hallId}"))
                ->with('error', 'Denah baru menghapus kursi yang sudah dipesan: ' . implode(', ', array_slice($missing, 0, 15)) . (count($missing) > 15 ? '…' : ''));
        }

        (new VenueHallModel())->update($hallId, $data);

        return redirect()->to(site_url("admin/venues/{$hall['venue_id']}/edit#hall-{$hallId}"))->with('success', "Hall {$data['name']} diperbarui.");
    }

    public function deleteHall(int $hallId)
    {
        $hall = (new VenueHallModel())->find($hallId) ?? throw PageNotFoundException::forPageNotFound();
        if ($this->upcomingSchedules('hall_id', $hallId) > 0) {
            return redirect()->back()->with('error', 'Hall masih dipakai jadwal mendatang.');
        }
        (new VenueHallModel())->delete($hallId);

        return redirect()->to(site_url("admin/venues/{$hall['venue_id']}/edit#halls"))->with('success', 'Hall dihapus.');
    }

    /** AJAX: pratinjau denah dari spesifikasi teks. */
    public function previewHall()
    {
        try {
            $map = SeatMapService::fromSpec((string) $this->request->getPost('spec'));

            return $this->response->setJSON(['ok' => true, 'map' => $map, 'capacity' => SeatMapService::capacity($map), 'zones' => SeatMapService::zoneCounts($map), 'csrf' => csrf_hash()]);
        } catch (RuntimeException $e) {
            return $this->response->setJSON(['ok' => false, 'error' => $e->getMessage(), 'csrf' => csrf_hash()]);
        }
    }

    // ------------------------------------------------------------------

    private function hallPayload(): array
    {
        $name = trim((string) $this->request->getPost('hall_name'));
        $type = strtoupper(trim((string) $this->request->getPost('hall_type')));
        if ($name === '' || mb_strlen($name) > 60) {
            return [null, 'Nama hall wajib diisi (maks. 60 karakter).'];
        }
        try {
            $map = SeatMapService::fromSpec((string) $this->request->getPost('seat_spec'));
        } catch (RuntimeException $e) {
            return [null, 'Denah kursi: ' . $e->getMessage()];
        }
        // Warna zona boleh disesuaikan admin.
        foreach ((array) $this->request->getPost('zone_color') as $zone => $color) {
            if (isset($map['zones'][$zone]) && preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $color)) {
                $map['zones'][$zone]['color'] = strtoupper($color);
            }
        }

        return [[
            'name'      => $name,
            'hall_type' => in_array($type, self::HALL_TYPES, true) ? $type : 'REGULER',
            'seat_map'  => json_encode($map),
            'capacity'  => SeatMapService::capacity($map),
            'status'    => $this->request->getPost('hall_status') === 'inactive' ? 'inactive' : 'active',
        ], null];
    }

    private function upcomingSchedules(string $column, int $id): int
    {
        return db_connect()->table('event_schedules')->where($column, $id)->where('deleted_at', null)
            ->where('status', 'active')->where('show_date >=', date('Y-m-d'))->countAllResults();
    }

    private function findVenue(int $id): array
    {
        return (new VenueModel())->find($id) ?? throw PageNotFoundException::forPageNotFound();
    }

    private function rules(): array
    {
        return [
            'city_id'     => 'required|is_not_unique[cities.id]',
            'name'        => 'required|max_length[120]',
            'brand'       => 'permit_empty|max_length[60]',
            'address'     => 'required|max_length[255]',
            'phone'       => 'permit_empty|max_length[30]',
            'map_url'     => 'permit_empty|valid_url_strict[https]|max_length[255]',
            'facilities'  => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|max_length[2000]',
            'status'      => 'required|in_list[active,inactive]',
        ];
    }

    private function payload(): array
    {
        $p = fn (string $k) => trim((string) $this->request->getPost($k)) ?: null;

        return [
            'city_id'     => (int) $this->request->getPost('city_id'),
            'name'        => (string) $p('name'),
            'brand'       => $p('brand'),
            'address'     => $p('address'),
            'phone'       => $p('phone'),
            'map_url'     => $p('map_url'),
            'facilities'  => $p('facilities'),
            'description' => $p('description'),
            'status'      => (string) $this->request->getPost('status'),
        ];
    }
}
