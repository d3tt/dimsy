<?php

namespace App\Controllers;

class Dimsy extends BaseController
{
    public function home()
    {
        return view('home_landing');
    }

public function index()
{
    return view('dimsy_chat');
}

public function dashboardView()
{
    return view('dashboard/index'); // Laporan 7 KPI Visdat (isi per KPI: app/Views/dashboard/kpi/)
}
}