<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Services\BookingService;

class CustomerController extends BaseController
{
    public function index()
    {
        (new BookingService())->expireOverdue();
        $uid = auth_id();

        return view('customer/dashboard', [
            'title'    => 'TIKETIN Saya',
            'bookings' => (new BookingModel())->withEvent()->where('bookings.user_id', $uid)
                ->orderBy('bookings.id', 'DESC')->findAll(5),
            'pending'  => (new BookingModel())->where('user_id', $uid)->where('status', 'pending')->countAllResults(),
            'tickets'  => (new ETicketModel())->withDetails()->where('bookings.user_id', $uid)->where('bookings.status', 'paid')
                ->where('e_tickets.status', 'valid')
                ->where('COALESCE(es.show_date, events.event_date) >= ' . db_connect()->escape(date('Y-m-d')), null, false)
                ->orderBy('COALESCE(es.show_date, events.event_date)', 'ASC', false)->orderBy('es.start_time', 'ASC')->findAll(20),
            'total'    => (new ETicketModel())->withDetails()->where('bookings.user_id', $uid)->countAllResults(),
            'events'   => (new EventModel())->published()->orderBy('events.event_date')->findAll(3),
        ]);
    }
}
