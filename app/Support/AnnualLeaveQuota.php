<?php

namespace App\Support;

use App\Models\Administration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class AnnualLeaveQuota
{
    public const LIMIT = 12;
    private const CATEGORY = 'cuti_tahunan';

    // AWAL Saldo dan validasi kuota per tahun kalender
    public static function balance(User $user, int $year, ?int $ignoredId = null, bool $lock = false): array
    {
        $yearStart = "{$year}-01-01";
        $yearEnd = "{$year}-12-31";
        $leaves = Administration::where('user_id', $user->id)
            ->where('leave_category', self::CATEGORY)
            ->whereIn('status', ['pending', 'approved'])
            ->where('start_date', '<=', $yearEnd)->where('end_date', '>=', $yearStart)
            ->when($ignoredId !== null, fn ($query) => $query->whereKeyNot($ignoredId))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['status', 'start_date', 'end_date', 'lama_hari_cuti', 'approved_work_dates']);

        $days = ['approved' => 0, 'pending' => 0];
        $holidays = null;
        foreach ($leaves as $leave) {
            if ($leave->status === 'approved' && $leave->approved_work_dates !== null) {
                $count = count(array_filter($leave->approved_work_dates, fn ($date) => $date >= $yearStart && $date <= $yearEnd));
            } elseif ($leave->status === 'approved' && $leave->start_date >= $yearStart && $leave->end_date <= $yearEnd) {
                // Arsip satu tahun sudah memiliki durasi akhir persetujuan.
                $count = max(0, (int) $leave->lama_hari_cuti);
            } else {
                // Pengajuan pending dan arsip lintas tahun lama dihitung dari kalender kerja.
                $holidays ??= WorkCalendar::holidays(self::date($yearStart), self::date($yearEnd));
                $start = self::date(max($yearStart, $leave->start_date));
                $end = self::date(min($yearEnd, $leave->end_date));
                $count = count(self::scheduledDates($start, $end, $holidays, $user));
            }
            $days[$leave->status] += $count;
        }

        return [
            'year' => $year,
            'limit' => self::LIMIT,
            'used' => $days['approved'],
            'pending' => $days['pending'],
            'remaining' => max(0, self::LIMIT - $days['approved']),
            'available' => max(0, self::LIMIT - $days['approved'] - $days['pending']),
        ];
    }

    // Panggil setelah mengunci baris akun pegawai di dalam transaksi.
    public static function validate(User $user, string $category, array $dates, ?int $ignoredId = null): void
    {
        if ($category !== self::CATEGORY) {
            return;
        }

        foreach (array_count_values(array_map(fn ($date) => substr($date, 0, 4), $dates)) as $year => $requestedDays) {
            $available = self::balance($user, $year, $ignoredId, lock: true)['available'];
            if ($requestedDays > $available) {
                throw ValidationException::withMessages([
                    'end_date' => "Kuota cuti tahunan {$year} yang tersedia untuk pengajuan ini adalah {$available} hari kerja. Periode yang dipilih membutuhkan {$requestedDays} hari kerja.",
                ]);
            }
        }
    }
    // AKHIR Saldo dan validasi kuota per tahun kalender

    // AWAL Hitung tanggal kerja pengajuan izin/cuti
    public static function workDates(string $from, string $to, User $user): array
    {
        $start = self::date($from);
        $end = self::date($to);
        if ($end->lt($start) || $start->diffInDays($end) >= 366) {
            throw ValidationException::withMessages(['end_date' => 'Periode izin atau cuti maksimal 366 hari kalender.']);
        }

        $dates = self::scheduledDates($start, $end, WorkCalendar::holidays($start, $end), $user);
        if (!$dates) {
            throw ValidationException::withMessages(['end_date' => 'Periode yang dipilih tidak berisi hari kerja.']);
        }

        return $dates;
    }

    private static function scheduledDates(Carbon $start, Carbon $end, Collection $holidays, User $user): array
    {
        $security = $user->employee?->role?->name === 'Satpam';
        $dates = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            if (WorkCalendar::worksOn($day, $holidays, $security)) {
                $dates[] = $day->toDateString();
            }
        }

        return $dates;
    }

    private static function date(string $value): Carbon
    {
        return Carbon::parse($value, WorkCalendar::TIMEZONE);
    }
    // AKHIR Hitung tanggal kerja pengajuan izin/cuti
}
