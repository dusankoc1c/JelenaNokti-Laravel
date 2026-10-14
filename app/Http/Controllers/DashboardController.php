<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        // Privremeno - zamenićemo pravim upitima kad napravimo reservations tabelu
        $ukupnoRezervacija = 0;
        $naCekanju = 0;
        $danas = 0;

        return view('admin.dashboard', [
            'ukupnoRezervacija' => $ukupnoRezervacija,
            'naCekanju' => $naCekanju,
            'danas' => $danas,
        ]);
    }
}
