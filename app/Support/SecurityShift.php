<?php

namespace App\Support;

use Carbon\Carbon;

class SecurityShift
{
    public const SCHEDULE = [
        'siang_12' => ['label' => 'Shift 1', 'start' => '06:30', 'end' => '18:30'],
        'malam_12' => ['label' => 'Shift 2', 'start' => '18:30', 'end' => '06:30'],
    ];

    // Kode lama tetap dibaca dengan jam asalnya agar riwayat tidak berubah.
    private const LEGACY_SCHEDULE = [
        'pagi' => ['label' => 'Shift lama', 'start' => '06:00', 'end' => '14:00'],
        'siang' => ['label' => 'Shift lama', 'start' => '14:00', 'end' => '22:00'],
        'malam' => ['label' => 'Shift lama', 'start' => '22:00', 'end' => '06:00'],
    ];

    public const TOLERANCE_MINUTES = 15;
    public const NIGHT_CHECKOUT_GRACE_MINUTES = 60;

    public static function details(?string $shift): ?array
    {
        if ($shift === null) {
            return null;
        }

        return self::SCHEDULE[$shift] ?? self::LEGACY_SCHEDULE[$shift] ?? null;
    }

    public static function overnightCodes(): array
    {
        return ['malam_12', 'malam'];
    }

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
            ->setTimeFromTimeString(self::details($shift)['end']);
    }

    private static function endsOvernight(string $shift): bool
    {
        return in_array($shift, self::overnightCodes(), true);
    }

    public static function isLate(Carbon $start, Carbon $now): bool
    {
        return $now->copy()->startOfMinute()->gt($start->copy()->addMinutes(self::TOLERANCE_MINUTES));
    }
}
