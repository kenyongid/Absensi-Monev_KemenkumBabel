<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WorkCalendar
{
    public const TIMEZONE = 'Asia/Jakarta';
    public const FRIDAY_CHECKOUT_TIME = '10:30';
    public const REGULAR_MONEV_END = '16:00';
    public const FRIDAY_MONEV_END = '10:00';

    public static function checkoutTime(Carbon $date, string $regularTime): string
    {
        return $date->isFriday() ? self::FRIDAY_CHECKOUT_TIME : $regularTime;
    }

    public static function monevEndTime(Carbon $date): string
    {
        return $date->isFriday() ? self::FRIDAY_MONEV_END : self::REGULAR_MONEV_END;
    }

    public static function holidays(Carbon $start, Carbon $end): Collection
    {
        return DB::table('attendance_holidays')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')->pluck('name', 'date');
    }

    public static function upcomingHolidays(Carbon $today): Collection
    {
        return DB::table('attendance_holidays')
            ->where('date', '>=', $today->toDateString())
            ->orderBy('date')
            ->limit(5)
            ->pluck('name', 'date');
    }

    public static function commemorationsForMonth(Carbon $month): Collection
    {
        $first = $month->copy()->startOfMonth()->toDateString();
        $last = $month->copy()->endOfMonth()->toDateString();

        return DB::table('attendance_commemorations')
            ->where(fn ($query) => $query->whereBetween('date', [$first, $last])
                ->orWhere(fn ($annual) => $annual->where('repeats_yearly', true)
                    ->where('date', '<', $first)->whereMonth('date', $month->month)))
            ->get()
            ->map(function ($event) use ($month) {
                $event->calendar_date = $month->format('Y-m-') . substr($event->date, 8, 2);
                return $event;
            })
            ->filter(fn ($event) => $event->calendar_date <= $last)
            ->sortBy([['calendar_date', 'asc'], ['name', 'asc']])
            ->groupBy('calendar_date');
    }

    public static function schedule(Carbon $date, Collection $holidays): string
    {
        return match (true) {
            $holidays->has($date->toDateString()) => 'nasional',
            $date->isWeekend() => 'libur',
            default => 'kantor',
        };
    }

    public static function isDayOff(string $schedule): bool
    {
        return in_array($schedule, ['nasional', 'libur'], true);
    }

    public static function worksOn(Carbon $date, Collection $holidays, bool $isSecurity): bool
    {
        return $isSecurity || !self::isDayOff(self::schedule($date, $holidays));
    }

    public static function todaySchedule(Carbon $date): string
    {
        return self::schedule($date, self::holidays($date, $date));
    }
}
