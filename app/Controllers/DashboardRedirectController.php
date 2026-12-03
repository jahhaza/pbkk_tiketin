<?php

namespace App\Controllers;

class DashboardRedirectController extends BaseController
{
    public function index()
    {
        return redirect()->to(dashboard_url());
    }
}
