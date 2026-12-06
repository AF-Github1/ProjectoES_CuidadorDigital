<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

class DateRangeResolver
{
    public const MAX_RANGE_DAYS = 366;

    /**
     * Safely resolve [from, to, rangeDays, isCustom] for dashboard/report queries.
     *
     * @return array{0: Carbon, 1: Carbon, 2: int, 3: bool}
     */
    public static function resolve(Request $request, int $defaultDays = 7): array
    {
        $fromParam = $request->query('from');
        $toParam = $request->query('to');

        if (is_string($fromParam) && $fromParam !== '' && is_string($toParam) && $toParam !== '') {
            $from = self::parseDate($fromParam)?->startOfDay();
            $to = self::parseDate($toParam)?->endOfDay();

            if ($from !== null && $to !== null && $from->lte($to)) {
                $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;

                if ($days > self::MAX_RANGE_DAYS) {
                    $from = $to->copy()->subDays(self::MAX_RANGE_DAYS - 1)->startOfDay();
                    $days = self::MAX_RANGE_DAYS;
                }

                return [$from, $to, $days, true];
            }
        }

        $range = in_array((int) $request->query('range', $defaultDays), [7, 14, 30], true)
            ? (int) $request->query('range', $defaultDays)
            : $defaultDays;

        $to = now()->endOfDay();
        $from = now()->subDays($range - 1)->startOfDay();

        return [$from, $to, $range, false];
    }

    public static function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || strlen($trimmed) > 64) {
            return null;
        }

        try {
            return Carbon::parse($trimmed)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}
