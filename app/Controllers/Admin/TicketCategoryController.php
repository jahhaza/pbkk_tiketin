<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventScheduleModel;
use App\Models\TicketCategoryModel;
use App\Models\VenueHallModel;
use App\Services\SeatMapService;
use CodeIgniter\Exceptions\PageNotFoundException;

/** FR-018 s.d. FR-025: kategori tiket, harga, kuota, periode, batas beli, status. */
class TicketCategoryController extends BaseController
{
    public function new(int $eventId)
    {
        $event    = $this->findAccessibleEvent($eventId);
        $schedule = $this->scheduleFor($eventId, (int) $this->request->getGet('schedule'));

        return view('admin/tickets/form', [
            'title'    => 'Tambah Kategori Tiket',
            'event'    => $event,
            'ticket'   => null,
            'schedule' => $schedule,
            'zones'    => $this->zonesFor($schedule),
        ]);
    }

    public function create(int $eventId)
    {
        $event = $this->findAccessibleEvent($eventId);
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $schedule = $this->scheduleFor($eventId, (int) $this->request->getPost('schedule_id'));
        $data     = $this->payload() + ['event_id' => $eventId, 'reserved_qty' => 0, 'sold_qty' => 0, 'schedule_id' => $schedule['id'] ?? null];
        $data['zone'] = $this->resolveZone($schedule);
        if ($schedule && $schedule['seating'] === 'reserved' && ! $data['zone']) {
            return redirect()->back()->withInput()->with('error', 'Pilih zona kursi untuk jadwal dengan kursi bernomor.');
        }
        (new TicketCategoryModel())->insert($data);
        log_activity('ticket.create', "Kategori tiket {$data['ticket_name']} untuk {$event['event_name']}");

        return redirect()->to(site_url("admin/events/{$eventId}" . ($schedule ? '?schedule=' . $schedule['id'] . '#tickets' : '')))->with('success', 'Kategori tiket ditambahkan.');
    }

    public function edit(int $id)
    {
        $ticket = $this->findTicket($id);

        $schedule = $this->scheduleFor((int) $ticket['event_id'], (int) $ticket['schedule_id']);

        return view('admin/tickets/form', [
            'title'    => 'Edit Kategori Tiket',
            'event'    => $this->findAccessibleEvent((int) $ticket['event_id']),
            'ticket'   => $ticket,
            'schedule' => $schedule,
            'zones'    => $this->zonesFor($schedule),
        ]);
    }

    public function update(int $id)
    {
        $ticket = $this->findTicket($id);
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload();
        $schedule = $this->scheduleFor((int) $ticket['event_id'], (int) $ticket['schedule_id']);
        if ($schedule) {
            $data['zone'] = $this->resolveZone($schedule) ?? $ticket['zone'];
        }
        $used = (int) $ticket['sold_qty'] + (int) $ticket['reserved_qty'];
        if ($data['quota'] < $used) {
            return redirect()->back()->withInput()->with('error', "Kuota tidak boleh lebih kecil dari tiket terjual + direservasi ({$used}).");
        }
        (new TicketCategoryModel())->update($id, $data);
        log_activity('ticket.update', "Mengubah kategori tiket {$data['ticket_name']}");

        return redirect()->to(site_url("admin/events/{$ticket['event_id']}" . ($ticket['schedule_id'] ? '?schedule=' . $ticket['schedule_id'] . '#tickets' : '')))->with('success', 'Kategori tiket diperbarui.');
    }

    public function toggle(int $id)
    {
        $ticket = $this->findTicket($id);
        $status = $ticket['status'] === 'active' ? 'inactive' : 'active';
        (new TicketCategoryModel())->update($id, ['status' => $status]);

        return redirect()->back()->with('success', "Kategori {$ticket['ticket_name']} " . ($status === 'active' ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    public function delete(int $id)
    {
        $ticket = $this->findTicket($id);
        if ((int) $ticket['sold_qty'] + (int) $ticket['reserved_qty'] > 0) {
            return redirect()->back()->with('error', 'Kategori sudah memiliki transaksi; nonaktifkan saja.');
        }
        (new TicketCategoryModel())->delete($id);

        return redirect()->back()->with('success', 'Kategori tiket dihapus.');
    }

    private function scheduleFor(int $eventId, int $scheduleId): ?array
    {
        if ($scheduleId <= 0) {
            return null;
        }
        $s = (new EventScheduleModel())->withDetails()->where('event_schedules.event_id', $eventId)->find($scheduleId);

        return $s ?: throw PageNotFoundException::forPageNotFound();
    }

    /** @return array<string,int> zona => jumlah kursi pada hall jadwal */
    private function zonesFor(?array $schedule): array
    {
        if (! $schedule || ! $schedule['hall_id']) {
            return [];
        }
        $hall = (new VenueHallModel())->find((int) $schedule['hall_id']);

        return SeatMapService::zoneCounts(SeatMapService::decode($hall['seat_map'] ?? null));
    }

    private function resolveZone(?array $schedule): ?string
    {
        $zone = strtoupper(trim((string) $this->request->getPost('zone')));

        return $zone !== '' && array_key_exists($zone, $this->zonesFor($schedule)) ? $zone : null;
    }

    private function findTicket(int $id): array
    {
        $ticket = (new TicketCategoryModel())->find($id);
        if (! $ticket || ! $this->canAccessEvent((int) $ticket['event_id'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $ticket;
    }

    private function rules(): array
    {
        return [
            'ticket_name'   => 'required|max_length[100]',
            'description'   => 'permit_empty|max_length[255]',
            'price'         => 'required|decimal|greater_than_equal_to[0]',
            'quota'         => 'required|is_natural_no_zero',
            'max_per_order' => 'required|is_natural_no_zero|less_than_equal_to[20]',
            'sale_start'    => 'required',
            'sale_end'      => 'required',
            'status'        => 'required|in_list[active,inactive]',
        ];
    }

    private function payload(): array
    {
        $start = date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('sale_start')));
        $end   = date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('sale_end')));
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }

        return [
            'ticket_name'   => trim((string) $this->request->getPost('ticket_name')),
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
            'price'         => (float) $this->request->getPost('price'),
            'quota'         => (int) $this->request->getPost('quota'),
            'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start'    => $start,
            'sale_end'      => $end,
            'status'        => (string) $this->request->getPost('status'),
        ];
    }
}
