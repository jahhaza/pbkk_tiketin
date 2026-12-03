<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CheckInModel;

/** FR-060: rekap kehadiran. */
class CheckInController extends BaseController
{
    public function index()
    {
        $model = (new CheckInModel())->withDetails();
        $this->scopeEvents($model, 'check_ins.event_id');

        $summary = $this->scopeEvents(
            db_connect()->table('events')
                ->select("events.id, events.event_name, events.event_date,
                    (SELECT COUNT(*) FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id WHERE b.event_id = events.id AND et.status <> 'cancelled') AS issued,
                    (SELECT COUNT(*) FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id WHERE b.event_id = events.id AND et.status = 'used') AS attended", false)
                ->where('events.deleted_at', null)->orderBy('events.event_date', 'DESC')
        )->get()->getResultArray();

        return view('admin/checkins/index', [
            'title'    => 'Rekap Check-in',
            'checkins' => $model->orderBy('check_ins.id', 'DESC')->findAll(1000),
            'summary'  => $summary,
        ]);
    }
}
