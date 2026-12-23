<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.index');
    }

    public function pos(): View
    {
        return view('dashboard.pos');
    }

    public function kds(): View
    {
        return view('dashboard.kds');
    }

    public function waiter(): View
    {
        return view('dashboard.waiter');
    }

    public function tables(): View
    {
        return view('dashboard.tables');
    }

    public function products(): View
    {
        return view('dashboard.products');
    }

    public function reports(): View
    {
        return view('dashboard.reports');
    }

    public function users(): View
    {
        return view('dashboard.users');
    }
}
