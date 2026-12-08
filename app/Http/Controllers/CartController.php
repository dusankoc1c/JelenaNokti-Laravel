<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\CartService;
use App\Services\TurnstileService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private AvailabilityService $availabilityService,
        private TurnstileService $turnstileService
    ) {}

    public function index()
    {
        $lines = $this->cartService->getLines();

        return view('cart.show', [
            'lines' => $lines,
            'summary' => $this->cartService->getSummary($lines),
            'bookableRange' => $this->availabilityService->getBookableDateRange(),
            // null kad je Turnstile iskljucen; tada se widget i skripta ne ucitavaju
            'turnstileSiteKey' => $this->turnstileService->siteKey(),
        ]);
    }

    // Dodavanje usluge (poziva se iz JavaScript-a, vraca JSON)
    public function store(Request $request)
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer'],
            'options' => ['nullable', 'array', 'max:20'],
            'options.*' => ['integer'],
        ]);

        $service = Service::where('is_active', true)
            ->with('optionGroups.options')
            ->find($data['service_id']);

        if ($service === null) {
            return response()->json([
                'message' => __('messages.cart_service_unavailable'),
                'errors' => ['service_id' => [__('messages.cart_service_unavailable')]],
            ], 422);
        }

        $optionIds = [];

        if (isset($data['options'])) {
            $optionIds = $data['options'];
        }

        $this->cartService->add($service, $optionIds);

        return response()->json([
            'message' => __('messages.cart_added', ['name' => $service->name]),
            'name' => $service->name,
            'count' => $this->cartService->count(),
        ]);
    }

    public function state()
    {
        return response()->json([
            'count' => $this->cartService->count(),
        ]);
    }

    public function destroy(int $serviceId)
    {
        $this->cartService->remove($serviceId);

        return redirect()->route('cart.index')->with('success', __('messages.cart_removed'));
    }
}
