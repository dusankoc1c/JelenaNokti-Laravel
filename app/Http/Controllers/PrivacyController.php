<?php

namespace App\Http\Controllers;

use App\Services\TurnstileService;

class PrivacyController extends Controller
{
    public function __construct(private TurnstileService $turnstileService)
    {}

    public function __invoke()
    {
        return view('legal.privacy', [
            'salon' => config('salon_contact'),
            // Cloudflare se pominje samo kad je zastita od botova zaista ukljucena
            'turnstileEnabled' => $this->turnstileService->isEnabled(),
        ]);
    }
}
