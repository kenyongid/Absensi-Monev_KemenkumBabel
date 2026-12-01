<?php

namespace App\Support;

use Carbon\Carbon;

class SecurityShift
{
    public const SCHEDULE = [
        'pagi' => ['label' => 'Pagi', 'start' => '06:00', 'end' => '14:00'],
        'siang' => ['label' => 'Siang', 'start' => '14:00', 'end' => '22:00'],
        'malam' => ['label' => 'Malam', 'start' => '22:00', 'end' => '06:00'],
    ];

    public const TOLERANCE_MINUTES = 15;

    public static function startForCheckIn(string $shift, Carbon $now): ?Carbon
    {
        $start = $now->copy()->setTimeFromTimeString(self::SCHEDULE[$shift]['start']);

        if (self::endsOvernight($shift) && $now->format('H:i') < self::SCHEDULE[$shift]['end']) {
            $start->subDay();
        }

        return $now->gte($start) && $now->lt(self::endsAt($shift, $start)) ? $start : null;
    }

    public static function endsAt(string $shift, Carbon $date): Carbon
    {
        return $date->copy()
            ->addDays((int) self::endsOvernight($shift))
            ->setTimeFromTimeString(self::SCHEDULE[$shift]['end']);
    }

    private static function endsOvernight(string $shift): bool
    {
        return self::SCHEDULE[$shift]['end'] <= self::SCHEDULE[$shift]['start'];
    }

    public static function isLate(Carbon $start, Carbon $now): bool
    {
        return $now->copy()->startOfMinute()->gt($start->copy()->addMinutes(self::TOLERANCE_MINUTES));
    }
}
