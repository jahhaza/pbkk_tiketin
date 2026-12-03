<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;

/** NFR-015: audit log aktivitas penting. */
class ActivityLogController extends BaseController
{
    public function index()
    {
        $logs = (new ActivityLogModel())->select('activity_logs.*, users.name AS user_name')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->orderBy('activity_logs.id', 'DESC')->findAll(1000);

        return view('admin/logs/index', ['title' => 'Log Aktivitas', 'logs' => $logs]);
    }
}
