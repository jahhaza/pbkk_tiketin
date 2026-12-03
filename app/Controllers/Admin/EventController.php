<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;

/** FR-008 s.d. FR-015: pengelolaan acara + penugasan officer. */
class EventController extends BaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $model  = (new EventModel())->withDetails();
        $this->scopeEvents($model);
        if ($status !== '') {
            $model->where('events.status', $status);
        }

        return view('admin/events/index', [
            'title'  => 'Data Acara',
            'events' => $model->orderBy('events.event_date', 'DESC')->findAll(),
            'status' => $status,
        ]);
    }

    public function new()
    {
        return view('admin/events/form', [
            'title'      => 'Tambah Acara',
            'event'      => null,
            'categories' => (new EventCategoryModel())->findAll(),
            'organizers' => (new UserModel())->byRole('organizer'),
        ]);
    }

    public function create()
    {
        if (! $this->validate($this->rules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model = new EventModel();
        $data  = $this->payload();
        $data['slug']         = $model->uniqueSlug($data['event_name']);
        $data['organizer_id'] = $this->isAdmin() && $this->request->getPost('organizer_id')
            ? (int) $this->request->getPost('organizer_id') : auth_id();
        $data['status']       = $this->resolveStatus((string) $this->request->getPost('status'));
        $data['poster']       = $this->handlePoster();

        $id = $model->insert($data, true);
        log_activity('event.create', "Membuat acara {$data['event_name']}");

        return redirect()->to(site_url("admin/events/{$id}"))
            ->with('success', 'Acara tersimpan. Tambahkan kategori tiket agar dapat dipesan.');
    }

    public function show(int $id)
    {
        $event = $this->findAccessibleEvent($id);

        $scheduleId = (int) $this->request->getGet('schedule');
        $schedules  = db_connect()->table('event_schedules es')
            ->select("es.*, v.name AS venue_name, c.name AS city_name, h.name AS hall_name, h.hall_type,
                (SELECT COALESCE(SUM(tc.quota),0) FROM ticket_categories tc WHERE tc.schedule_id = es.id AND tc.deleted_at IS NULL) AS quota,
                (SELECT COALESCE(SUM(tc.sold_qty),0) FROM ticket_categories tc WHERE tc.schedule_id = es.id AND tc.deleted_at IS NULL) AS sold,
                (SELECT MIN(tc.price) FROM ticket_categories tc WHERE tc.schedule_id = es.id AND tc.deleted_at IS NULL) AS min_price,
                (SELECT MAX(tc.price) FROM ticket_categories tc WHERE tc.schedule_id = es.id AND tc.deleted_at IS NULL) AS max_price", false)
            ->join('venues v', 'v.id = es.venue_id')->join('cities c', 'c.id = v.city_id')->join('venue_halls h', 'h.id = es.hall_id', 'left')
            ->where('es.event_id', $id)->where('es.deleted_at', null)
            ->where('es.show_date >=', $this->request->getGet('past') ? '1970-01-01' : date('Y-m-d'))
            ->orderBy('es.show_date')->orderBy('es.start_time')->get()->getResultArray();
        $tickets = (new TicketCategoryModel())->forEvent($id);
        $tickets = array_values(array_filter($tickets, static fn ($t) => $scheduleId ? (int) $t['schedule_id'] === $scheduleId : empty($t['schedule_id'])));

        return view('admin/events/show', [
            'title'    => $event['event_name'],
            'event'    => $event,
            'schedules' => $schedules,
            'scheduleId' => $scheduleId,
            'tickets'  => $tickets,
            'officers' => (new EventOfficerModel())->officersForEvent($id),
            'allOfficers' => (new UserModel())->byRole('officer'),
        ]);
    }

    public function edit(int $id)
    {
        return view('admin/events/form', [
            'title'      => 'Edit Acara',
            'event'      => $this->findAccessibleEvent($id),
            'categories' => (new EventCategoryModel())->findAll(),
            'organizers' => (new UserModel())->byRole('organizer'),
        ]);
    }

    public function update(int $id)
    {
        $event = $this->findAccessibleEvent($id);
        if (! $this->validate($this->rules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model = new EventModel();
        $data  = $this->payload();
        if ($data['event_name'] !== $event['event_name']) {
            $data['slug'] = $model->uniqueSlug($data['event_name'], $id);
        }
        if ($this->isAdmin() && $this->request->getPost('organizer_id')) {
            $data['organizer_id'] = (int) $this->request->getPost('organizer_id');
        }
        $data['status'] = $this->resolveStatus((string) $this->request->getPost('status'), $event['status']);
        if ($poster = $this->handlePoster()) {
            $this->deletePoster($event['poster']);
            $data['poster'] = $poster;
        }
        $model->update($id, $data);
        log_activity('event.update', "Mengubah acara {$data['event_name']}");

        return redirect()->to(site_url("admin/events/{$id}"))->with('success', 'Perubahan acara tersimpan.');
    }

    /** FR-010: hapus (soft delete) atau arsipkan bila sudah ada transaksi. */
    public function delete(int $id)
    {
        $event = $this->findAccessibleEvent($id);
        $hasBookings = db_connect()->table('bookings')->where('event_id', $id)->countAllResults() > 0;
        $model       = new EventModel();

        if ($hasBookings) {
            $model->update($id, ['status' => 'archived']);
            $msg = 'Acara memiliki transaksi sehingga diarsipkan (tidak dihapus).';
        } else {
            $model->delete($id);
            $msg = 'Acara dihapus.';
        }
        log_activity('event.delete', "{$msg} {$event['event_name']}");

        return redirect()->to(site_url('admin/events'))->with('success', $msg);
    }

    /** FR-015: ubah status publikasi. Organizer mengajukan, Admin menyetujui. */
    public function status(int $id)
    {
        $event  = $this->findAccessibleEvent($id);
        $status = $this->resolveStatus((string) $this->request->getPost('status'), $event['status']);
        (new EventModel())->update($id, ['status' => $status]);
        log_activity('event.status', "Status acara {$event['event_name']} menjadi {$status}");

        return redirect()->back()->with('success', 'Status acara: ' . ucfirst($status));
    }

    public function assignOfficer(int $id)
    {
        $this->findAccessibleEvent($id);
        $officerId = (int) $this->request->getPost('officer_id');
        $officer   = (new UserModel())->withRole()->where('users.id', $officerId)->where('roles.role_name', 'officer')->first();
        if (! $officer) {
            return redirect()->back()->with('error', 'Petugas tidak valid.');
        }
        $model = new EventOfficerModel();
        if (! $model->where(['event_id' => $id, 'officer_id' => $officerId])->first()) {
            $model->insert(['event_id' => $id, 'officer_id' => $officerId, 'assigned_at' => date('Y-m-d H:i:s')]);
            log_activity('event.assign_officer', "Menugaskan {$officer['name']} ke acara #{$id}");
        }

        return redirect()->back()->with('success', 'Petugas ditugaskan.');
    }

    public function removeOfficer(int $id, int $officerId)
    {
        $this->findAccessibleEvent($id);
        (new EventOfficerModel())->where(['event_id' => $id, 'officer_id' => $officerId])->delete();

        return redirect()->back()->with('success', 'Penugasan petugas dihapus.');
    }

    // ------------------------------------------------------------------

    private function rules(bool $isNew): array
    {
        $cfg = config('Tiketin');

        return [
            'event_name'  => 'required|min_length[3]|max_length[150]',
            'category_id' => 'required|is_not_unique[event_categories.id]',
            'description' => 'permit_empty|max_length[10000]',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
            'end_time'    => 'permit_empty|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
            'venue'       => 'required|max_length[150]',
            'city'        => 'permit_empty|max_length[80]',
            'address'     => 'permit_empty|max_length[255]',
            'duration_minutes' => 'permit_empty|is_natural|less_than[1441]',
            'age_rating'  => 'permit_empty|in_list[SU,13+,17+,21+]',
            'genre'       => 'permit_empty|max_length[120]',
            'trailer_url' => 'permit_empty|valid_url_strict[https]|max_length[255]',
            'performers'  => 'permit_empty|max_length[255]',
            'poster'      => 'permit_empty|is_image[poster]|max_size[poster,' . $cfg->posterMaxKb . ']|mime_in[poster,' . implode(',', $cfg->posterMimes) . ']',
        ];
    }

    private function payload(): array
    {
        return [
            'event_name'  => trim((string) $this->request->getPost('event_name')),
            'category_id' => (int) $this->request->getPost('category_id'),
            'description' => (string) $this->request->getPost('description'),
            'event_date'  => (string) $this->request->getPost('event_date'),
            'start_time'  => (string) $this->request->getPost('start_time'),
            'end_time'    => $this->request->getPost('end_time') ?: null,
            'venue'       => trim((string) $this->request->getPost('venue')),
            'city'        => trim((string) $this->request->getPost('city')) ?: null,
            'address'     => trim((string) $this->request->getPost('address')) ?: null,
            'is_featured' => $this->isAdmin() ? (int) (bool) $this->request->getPost('is_featured') : 0,
            'duration_minutes' => (int) $this->request->getPost('duration_minutes') ?: null,
            'age_rating'  => $this->request->getPost('age_rating') ?: null,
            'genre'       => trim((string) $this->request->getPost('genre')) ?: null,
            'trailer_url' => trim((string) $this->request->getPost('trailer_url')) ?: null,
            'performers'  => trim((string) $this->request->getPost('performers')) ?: null,
        ];
    }

    /**
     * Organizer tidak bisa langsung publish bila persetujuan admin diaktifkan:
     * permintaan "published" diubah menjadi "pending".
     */
    private function resolveStatus(string $requested, string $current = 'draft'): string
    {
        $allowed = ['draft', 'pending', 'published', 'archived'];
        if (! in_array($requested, $allowed, true)) {
            return $current;
        }
        if ($requested === 'published' && ! $this->isAdmin() && config('Tiketin')->requireEventApproval) {
            return $current === 'published' ? 'published' : 'pending';
        }

        return $requested;
    }

    /** Upload poster: nama acak + validasi MIME (PRD 7.3). */
    private function handlePoster(): ?string
    {
        $file = $this->request->getFile('poster');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        if (! in_array($file->getMimeType(), config('Tiketin')->posterMimes, true)) {
            return null;
        }
        $name = $file->getRandomName();
        $file->move(FCPATH . 'uploads/posters', $name);

        return $name;
    }

    private function deletePoster(?string $poster): void
    {
        if ($poster && is_file(FCPATH . 'uploads/posters/' . basename($poster))) {
            @unlink(FCPATH . 'uploads/posters/' . basename($poster));
        }
    }
}
