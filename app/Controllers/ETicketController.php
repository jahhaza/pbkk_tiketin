<?php

namespace App\Controllers;

use App\Models\ETicketModel;
use App\Services\PdfService;
use App\Services\QRCodeService;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

/** FR-048, FR-049, FR-051: e-ticket di akun pelanggan dan unduh PDF. */
class ETicketController extends BaseController
{
    public function index()
    {
        $filter = (string) $this->request->getGet('filter');
        $db     = db_connect();
        $date   = 'COALESCE(es.show_date, events.event_date)';
        $model  = (new ETicketModel())->withDetails()->where('bookings.user_id', auth_id())->where('bookings.status', 'paid');
        if ($filter === 'past') {
            $model->groupStart()->where("{$date} < " . $db->escape(date('Y-m-d')), null, false)->orWhere('e_tickets.status !=', 'valid')->groupEnd();
            $model->orderBy($date . ' DESC', '', false);
        } else {
            $model->where("{$date} >= " . $db->escape(date('Y-m-d')), null, false)->where('e_tickets.status', 'valid');
            $model->orderBy($date, 'ASC', false)->orderBy('es.start_time', 'ASC');
        }

        return view('tickets/index', [
            'title'   => 'Tiket Saya',
            'tickets' => $model->findAll(),
            'filter'  => $filter,
        ]);
    }

    public function show(string $code)
    {
        $ticket       = $this->ownedTicket($code);
        $ticket['qr'] = (new QRCodeService())->dataUri($ticket['qr_token'], 8);

        return view('tickets/show', ['title' => 'E-Ticket ' . $ticket['ticket_code'], 'ticket' => $ticket]);
    }

    public function pdf(string $code)
    {
        $ticket = $this->ownedTicket($code);

        try {
            $pdf = (new PdfService())->ticketsPdf([$ticket]);
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="E-Ticket-' . $ticket['ticket_code'] . '.pdf"')
            ->setBody($pdf);
    }

    private function ownedTicket(string $code): array
    {
        $ticket = (new ETicketModel())->withDetails()->where('e_tickets.ticket_code', $code)->first();
        if (! $ticket || (int) $ticket['user_id'] !== auth_id()) {
            throw PageNotFoundException::forPageNotFound('Tiket tidak ditemukan.');
        }

        return $ticket;
    }
}
