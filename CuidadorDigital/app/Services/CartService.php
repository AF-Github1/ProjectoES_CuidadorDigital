<?php

namespace App\Services;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Collection;

class CartService
{
    public const SESSION_KEY = 'cart';

    public const DATES_SESSION_KEY = 'cart_dates';

    public function add(int $pin): bool
    {
        $pins = $this->pins();

        if (in_array($pin, $pins, true)) {
            return false;
        }

        $pins[] = $pin;
        session()->put(self::SESSION_KEY, $pins);

        return true;
    }

    public function remove(int $pin): void
    {
        $pins = array_values(array_filter(
            $this->pins(),
            fn (int $existing): bool => $existing !== $pin
        ));

        if ($pins === []) {
            session()->forget(self::SESSION_KEY);
        } else {
            session()->put(self::SESSION_KEY, $pins);
        }
    }

    public function clear(): void
    {
        session()->forget([self::SESSION_KEY, self::DATES_SESSION_KEY]);
    }

    public function pins(): array
    {
        if (! request()->hasSession()) {
            return [];
        }

        $raw = (array) session()->get(self::SESSION_KEY, []);

        return array_values(array_unique(array_map('intval', $raw)));
    }

    public function items(): Collection
    {
        $pins = $this->pins();

        if ($pins === []) {
            return new Collection;
        }

        $byPin = Equipment::with(['specification', 'category', 'location'])
            ->whereIn('pin', $pins)
            ->get()
            ->keyBy('pin');

        $ordered = new Collection;
        $validPins = [];
        foreach ($pins as $pin) {
            if ($byPin->has($pin)) {
                $ordered->push($byPin->get($pin));
                $validPins[] = $pin;
            }
        }

        // Prune stale/soft-deleted PINs from session so checkout and badge counts stay consistent.
        if (count($validPins) !== count($pins) && request()->hasSession()) {
            if ($validPins === []) {
                session()->forget(self::SESSION_KEY);
            } else {
                session()->put(self::SESSION_KEY, $validPins);
            }
        }

        return $ordered;
    }

    public function count(): int
    {
        $pins = $this->pins();
        if ($pins === []) {
            return 0;
        }

        return Equipment::query()->whereIn('pin', $pins)->count();
    }

    public function has(int $pin): bool
    {
        return in_array($pin, $this->pins(), true);
    }

    public function rememberDates(?string $from, ?string $until): void
    {
        if ($from && $until) {
            session()->put(self::DATES_SESSION_KEY, [
                'from' => $from,
                'until' => $until,
            ]);
        }
    }

    public function rememberedDates(): array
    {
        if (! request()->hasSession()) {
            return ['from' => null, 'until' => null];
        }

        $dates = (array) session()->get(self::DATES_SESSION_KEY, []);

        return [
            'from' => isset($dates['from']) ? (string) $dates['from'] : null,
            'until' => isset($dates['until']) ? (string) $dates['until'] : null,
        ];
    }
}
