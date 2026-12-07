<?php

namespace App\Http\Controllers;

use App\Services\AdminDashboardService;

class DashboardController extends Controller
{
    public function __construct(private AdminDashboardService $dashboardService)
    {}

    // Admin pocetna: zahtevi za potvrdu i potvrdjeni termini za narednih 7 dana
    public function index()
    {
        return view('admin.dashboard', $this->dashboardService->build());
    }
}
