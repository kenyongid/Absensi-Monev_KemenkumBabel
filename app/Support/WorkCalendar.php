<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WorkCalendar
{
    public const TIMEZONE = 'Asia/Jakarta';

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

    public static function schedule(Carbon $date, Collection $holidays): string
    {
        return match (true) {
            $holidays->has($date->toDateString()) => 'nasional',
            $date->isWeekend() => 'libur',
            $date->isFriday() => 'wfa',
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
