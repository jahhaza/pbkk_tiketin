<?php

namespace App\Controllers\Officer;

use App\Controllers\BaseController;
use App\Models\CheckInModel;
use App\Models\EventModel;
use App\Services\TicketService;

/** PRD 4.7 & 9.4: halaman petugas - pilih acara, kamera pemindai QR, hasil validasi, riwayat. */
class ValidationController extends BaseController
{
    public function dashboard()
    {
        return redirect()->to(site_url('officer/scan'));
    }

    public function index()
    {
        $events = $this->events();
        $active = (int) ($this->request->getGet('event_id') ?: ($events[0]['id'] ?? 0));

        return view('officer/scan', [
            'title'   => 'Scan QR Tiket',
            'events'  => $events,
            'eventId' => $active,
            'recent'  => $active ? (new CheckInModel())->withDetails()->where('check_ins.event_id', $active)
                ->orderBy('check_ins.id', 'DESC')->findAll(10) : [],
        ]);
    }

    /** AJAX: validasi QR. Response JSON + token CSRF baru. */
    public function validateTicket()
    {
        $eventId = (int) $this->request->getPost('event_id');
        $token   = (string) $this->request->getPost('qr_token');

        if (! $eventId || ! $this->canAccessEvent($eventId)) {
            $result = ['ok' => false, 'code' => 'forbidden', 'message' => 'Anda tidak ditugaskan pada acara ini.'];
        } else {
            $result = (new TicketService())->checkIn($token, $eventId, auth_id());
        }

        $t = $result['ticket'] ?? null;

        return $this->response->setJSON([
            'ok'      => $result['ok'],
            'code'    => $result['code'],
            'message' => $result['message'],
            'ticket'  => $t ? [
                'ticket_code'   => $t['ticket_code'],
                'attendee_name' => $t['attendee_name'],
                'ticket_name'   => $t['ticket_name'],
                'seat_label'    => $t['seat_label'] ?? null,
                'hall_name'     => $t['hall_name'] ?? null,
                'session'       => ! empty($t['event_date']) ? tgl_indo($t['event_date']) . ' ' . jam($t['start_time']) : null,
                'event_name'    => $t['event_name'],
                'booking_code'  => $t['booking_code'],
                'status'        => $t['status'],
                'used_at'       => $t['used_at'] ?? null,
            ] : null,
            'csrf'    => ['name' => csrf_token(), 'hash' => csrf_hash()],
        ]);
    }

    public function history()
    {
        $model = (new CheckInModel())->withDetails();
        $this->scopeEvents($model, 'check_ins.event_id');
        if (auth_role() === 'officer') {
            $model->where('check_ins.officer_id', auth_id());
        }

        return view('officer/history', [
            'title'    => 'Riwayat Check-in',
            'checkins' => $model->orderBy('check_ins.id', 'DESC')->findAll(500),
        ]);
    }

    private function events(): array
    {
        $model = (new EventModel())->select('events.id, events.event_name, events.event_date, events.venue')
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d', strtotime('-1 day')));
        $this->scopeEvents($model);

        return $model->orderBy('events.event_date')->findAll();
    }
}
