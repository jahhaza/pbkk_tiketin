<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\BookingService;

/** Dashboard Admin & Organizer (PRD 9.4, FR-068). */
class DashboardController extends BaseController
{
    public function index()
    {
        (new BookingService())->expireOverdue();
        $db = db_connect();

        $events = $this->scopeEvents($db->table('events')->where('deleted_at', null));
        $totalEvents = (clone $events)->countAllResults(false);
        $activeEvents = $events->where('status', 'published')->where('event_date >=', date('Y-m-d'))->countAllResults();

        $tickets = $this->scopeEvents(
            $db->table('ticket_categories tc')->select('COALESCE(SUM(tc.quota),0) quota, COALESCE(SUM(tc.sold_qty),0) sold, COALESCE(SUM(tc.reserved_qty),0) reserved', false)
                ->join('events', 'events.id = tc.event_id')->where('tc.deleted_at', null)->where('events.deleted_at', null)
        )->get()->getRowArray();

        $paid = $this->scopeEvents(
            $db->table('bookings')->select('COUNT(*) trx, COALESCE(SUM(total_amount),0) revenue', false)
                ->join('events', 'events.id = bookings.event_id')->where('bookings.status', 'paid')
        )->get()->getRowArray();

        $pendingTrx = $this->scopeEvents(
            $db->table('bookings')->join('events', 'events.id = bookings.event_id')->where('bookings.status', 'pending')
        )->countAllResults();

        $checkins = $this->scopeEvents(
            $db->table('e_tickets')->select("COUNT(*) issued, SUM(e_tickets.status = 'used') used", false)
                ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
                ->join('bookings', 'bookings.id = booking_items.booking_id')
                ->join('events', 'events.id = bookings.event_id')
        )->get()->getRowArray();

        // Grafik penjualan 14 hari terakhir
        $chartRows = $this->scopeEvents(
            $db->table('bookings')->select('DATE(bookings.paid_at) d, COALESCE(SUM(bookings.total_amount),0) revenue, COUNT(*) trx', false)
                ->join('events', 'events.id = bookings.event_id')->where('bookings.status', 'paid')
                ->where('bookings.paid_at >=', date('Y-m-d 00:00:00', strtotime('-13 days')))
                ->groupBy('DATE(bookings.paid_at)')
        )->get()->getResultArray();
        $byDay = array_column($chartRows, null, 'd');
        $chart = ['labels' => [], 'revenue' => [], 'trx' => []];
        for ($i = 13; $i >= 0; $i--) {
            $d                  = date('Y-m-d', strtotime("-{$i} days"));
            $chart['labels'][]  = date('d/m', strtotime($d));
            $chart['revenue'][] = (float) ($byDay[$d]['revenue'] ?? 0);
            $chart['trx'][]     = (int) ($byDay[$d]['trx'] ?? 0);
        }

        $recent = $this->scopeEvents(
            $db->table('bookings')->select('bookings.booking_code, bookings.customer_name, bookings.total_amount, bookings.status, bookings.created_at, events.event_name')
                ->join('events', 'events.id = bookings.event_id')->orderBy('bookings.id', 'DESC')->limit(8)
        )->get()->getResultArray();

        $popular = $this->scopeEvents(
            $db->table('events')->select('events.id, events.event_name, events.event_date, events.status, COALESCE(SUM(tc.sold_qty),0) sold, COALESCE(SUM(tc.quota),0) quota', false)
                ->join('ticket_categories tc', 'tc.event_id = events.id AND tc.deleted_at IS NULL', 'left', false)
                ->where('events.deleted_at', null)->groupBy('events.id')->orderBy('sold', 'DESC')->limit(5)
        )->get()->getResultArray();

        $pendingApproval = auth_role() === 'admin'
            ? $db->table('events')->where('status', 'pending')->where('deleted_at', null)->countAllResults()
            : 0;

        return view('admin/dashboard', [
            'title' => 'Dashboard',
            'stats' => [
                'events'        => $totalEvents,
                'active_events' => $activeEvents,
                'quota'         => (int) $tickets['quota'],
                'sold'          => (int) $tickets['sold'],
                'available'     => max(0, (int) $tickets['quota'] - (int) $tickets['sold'] - (int) $tickets['reserved']),
                'trx'           => (int) $paid['trx'],
                'revenue'       => (float) $paid['revenue'],
                'pending_trx'   => $pendingTrx,
                'issued'        => (int) $checkins['issued'],
                'checked_in'    => (int) $checkins['used'],
                'approval'      => $pendingApproval,
            ],
            'chart'   => $chart,
            'recent'  => $recent,
            'popular' => $popular,
        ]);
    }
}
