<?php

namespace App\Services;

use App\Models\Service;
use Illuminate\Validation\ValidationException;

class CartService
{
    // U sesiji se cuvaju samo ID-evi: [service_id => [option_id, option_id]]
    // Cene, trajanje i nazivi se uvek racunaju iz baze, nikad iz podataka koje salje browser.
    private const SESSION_KEY = 'cart';

    // Dodaje uslugu u korpu. Ako vec postoji, zamenjuje izabrane opcije.
    public function add(Service $service, array $optionIds): void
    {
        $cleanOptionIds = $this->validateOptions($service, $optionIds);

        $cart = session()->get(self::SESSION_KEY, []);
        $cart[$service->id] = $cleanOptionIds;
        session()->put(self::SESSION_KEY, $cart);
    }

    public function remove(int $serviceId): void
    {
        $cart = session()->get(self::SESSION_KEY, []);

        unset($cart[$serviceId]);

        session()->put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return count($this->getLines());
    }

    // Stavke korpe sa izracunatom cenom i trajanjem.
    // Usluge koje su u medjuvremenu obrisane ili deaktivirane ispadaju iz korpe.
    public function getLines(): array
    {
        $cart = session()->get(self::SESSION_KEY, []);

        if (count($cart) == 0) {
            return [];
        }

        $services = Service::where('is_active', true)
            ->whereIn('id', array_keys($cart))
            ->with('optionGroups.options')
            ->get()
            ->keyBy('id');

        $lines = [];
        $validCart = [];

        foreach ($cart as $serviceId => $optionIds) {
            if (!isset($services[$serviceId])) {
                continue;
            }

            $lines[] = $this->buildLine($services[$serviceId], $optionIds);
            $validCart[$serviceId] = $optionIds;
        }

        if (count($validCart) != count($cart)) {
            session()->put(self::SESSION_KEY, $validCart);
        }

        return $lines;
    }

    // Ukupno trajanje i cena. Ako bilo koja stavka nema cenu, ukupna cena je "Na upit".
    public function getSummary(array $lines): array
    {
        $totalMinutes = 0;
        $totalPrice = 0.0;
        $hasUnpriced = false;

        foreach ($lines as $line) {
            $totalMinutes += $line['minutes'];

            if ($line['price'] === null) {
                $hasUnpriced = true;
            } else {
                $totalPrice += $line['price'];
            }
        }

        if ($hasUnpriced) {
            $price = null;
        } else {
            $price = $totalPrice;
        }

        return [
            'count' => count($lines),
            'minutes' => $totalMinutes,
            'duration_label' => $this->formatDuration($totalMinutes),
            'price' => $price,
            'price_label' => $this->formatPrice($price),
        ];
    }

    private function buildLine(Service $service, array $optionIds): array
    {
        $price = null;
        $minutes = $service->duration_minutes;
        $optionLabels = [];

        if ($service->price !== null) {
            $price = (float) $service->price;
        }

        foreach ($service->optionGroups as $optionGroup) {
            foreach ($optionGroup->options as $option) {
                if (!in_array((int) $option->id, $optionIds, true)) {
                    continue;
                }

                $optionLabels[] = $optionGroup->name . ': ' . $option->name;
                $minutes += (int) $option->duration_delta;

                if ($price !== null) {
                    $price += (float) $option->price_delta;
                }
            }
        }

        if ($price !== null && $price < 0) {
            $price = 0.0;
        }

        if ($minutes < 5) {
            $minutes = 5;
        }

        return [
            'service' => $service,
            'options_text' => implode(', ', $optionLabels),
            'price' => $price,
            'price_label' => $this->formatPrice($price),
            'minutes' => $minutes,
            'duration_label' => $this->formatDuration($minutes),
        ];
    }

    // Proverava da izabrane opcije pripadaju usluzi, da je iz svake grupe izabrana najvise jedna
    // i da je izabrana po jedna iz svake obavezne grupe.
    private function validateOptions(Service $service, array $optionIds): array
    {
        $service->loadMissing('optionGroups.options');

        $groupByOption = [];

        foreach ($service->optionGroups as $optionGroup) {
            foreach ($optionGroup->options as $option) {
                $groupByOption[$option->id] = $optionGroup->id;
            }
        }

        $cleanIds = [];
        $pickedPerGroup = [];

        foreach ($optionIds as $optionId) {
            $optionId = (int) $optionId;

            if (!isset($groupByOption[$optionId])) {
                throw ValidationException::withMessages([
                    'options' => __('messages.cart_option_invalid'),
                ]);
            }

            $groupId = $groupByOption[$optionId];

            if (isset($pickedPerGroup[$groupId])) {
                throw ValidationException::withMessages([
                    'options' => __('messages.cart_option_invalid'),
                ]);
            }

            $pickedPerGroup[$groupId] = true;
            $cleanIds[] = $optionId;
        }

        foreach ($service->optionGroups as $optionGroup) {
            if ($optionGroup->is_required && !isset($pickedPerGroup[$optionGroup->id])) {
                throw ValidationException::withMessages([
                    'options' => __('messages.cart_option_required', ['group' => $optionGroup->name]),
                ]);
            }
        }

        return $cleanIds;
    }

    private function formatPrice(?float $price): string
    {
        if ($price === null) {
            return 'Na upit';
        }

        return number_format($price, 0, ',', '.') . ' RSD';
    }

    private function formatDuration(int $totalMinutes): string
    {
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return $hours . 'h ' . $minutes . ' min';
        }

        if ($hours > 0) {
            return $hours . 'h';
        }

        return $minutes . ' min';
    }
}
