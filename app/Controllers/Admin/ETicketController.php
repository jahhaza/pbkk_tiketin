<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ETicketModel;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;

class ETicketController extends BaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $model  = (new ETicketModel())->withDetails();
        $this->scopeEvents($model);
        if ($status !== '') {
            $model->where('e_tickets.status', $status);
        }

        return view('admin/etickets/index', [
            'title'   => 'Data E-Ticket',
            'tickets' => $model->orderBy('e_tickets.id', 'DESC')->findAll(2000),
            'status'  => $status,
        ]);
    }

    public function resend(int $id)
    {
        $ticket = (new ETicketModel())->withDetails()->where('e_tickets.id', $id)->first();
        if (! $ticket || ! $this->canAccessEvent((int) $ticket['event_id'])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $ok = (new TicketService())->sendEmail((int) $ticket['booking_id']);

        return redirect()->back()->with($ok ? 'success' : 'error', $ok ? 'E-ticket dikirim ulang ke email pemesan.' : 'Email gagal dikirim. Periksa konfigurasi email.');
    }
}
