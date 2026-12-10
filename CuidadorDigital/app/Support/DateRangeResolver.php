<?php

namespace App\Support;

use App\Models\DoseLog;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

class DateRangeResolver
{
    public const MAX_RANGE_DAYS = 366;

    /**
     * Safely resolve [from, to, rangeDays, isCustom, isAllTime] for dashboard/report queries.
     *
     * @return array{0: Carbon, 1: Carbon, 2: int, 3: bool, 4: bool}
     */
    public static function resolve(Request $request, int $defaultDays = 7, ?Nucleus $nucleus = null): array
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

                return [$from, $to, $days, true, false];
            }
        }

        if ($request->query('range') === 'all') {
            $to = now()->endOfDay();
            $from = self::resolveAllTimeStart($nucleus, $to);
            $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);

            return [$from, $to, $days, false, true];
        }

        $range = in_array((int) $request->query('range', $defaultDays), [7, 14, 30], true)
            ? (int) $request->query('range', $defaultDays)
            : $defaultDays;

        $to = now()->endOfDay();
        $from = now()->subDays($range - 1)->startOfDay();

        return [$from, $to, $range, false, false];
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

    private static function resolveAllTimeStart(?Nucleus $nucleus, Carbon $fallbackEnd): Carbon
    {
        if ($nucleus === null) {
            return $fallbackEnd->copy()->subDays(29)->startOfDay();
        }

        $candidates = [];

        if ($nucleus->created_at !== null) {
            $candidates[] = $nucleus->created_at->copy();
        }

        $earliestDose = DoseLog::query()
            ->where('nucleus_id', $nucleus->id)
            ->min('scheduled_for');
        if ($earliestDose !== null) {
            $parsed = self::parseDate((string) $earliestDose);
            if ($parsed !== null) {
                $candidates[] = $parsed;
            }
        }

        $earliestMetric = MetricRecord::query()
            ->where('nucleus_id', $nucleus->id)
            ->min('recorded_at');
        if ($earliestMetric !== null) {
            $parsed = self::parseDate((string) $earliestMetric);
            if ($parsed !== null) {
                $candidates[] = $parsed;
            }
        }

        if ($candidates === []) {
            return $fallbackEnd->copy()->startOfDay();
        }

        usort($candidates, fn (Carbon $a, Carbon $b): int => $a->getTimestamp() <=> $b->getTimestamp());

        $earliest = $candidates[0]->startOfDay();

        return $earliest->gt($fallbackEnd) ? $fallbackEnd->copy()->startOfDay() : $earliest;
    }
}
