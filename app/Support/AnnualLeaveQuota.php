<?php

namespace App\Support;

use App\Models\Administration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class AnnualLeaveQuota
{
    public const LIMIT = 12;
    public const CATEGORIES = ['cuti_tahunan', 'cuti_sakit'];

    private const BALANCE_COLUMNS = ['status', 'start_date', 'end_date', 'lama_hari_cuti', 'approved_work_dates'];

    // AWAL Saldo dan validasi kuota per tahun kalender
    public static function balance(User $user, int $year, ?int $ignoredId = null, bool $lock = false): array
    {
        $leaves = self::quotaLeaves($user, $ignoredId)
            ->where('start_date', '<=', "{$year}-12-31")->where('end_date', '>=', "{$year}-01-01")
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(self::BALANCE_COLUMNS);

        return self::summarize($user, $year, $leaves);
    }

    private static function quotaLeaves(User $user, ?int $ignoredId): Builder
    {
        return Administration::where('user_id', $user->id)
            ->whereIn('leave_category', self::CATEGORIES)
            ->whereIn('status', ['pending', 'approved'])
            ->when($ignoredId !== null, fn ($query) => $query->whereKeyNot($ignoredId));
    }

    private static function summarize(User $user, int $year, iterable $leaves): array
    {
        $yearStart = "{$year}-01-01";
        $yearEnd = "{$year}-12-31";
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
        if (!in_array($category, self::CATEGORIES, true)) {
            return;
        }

        foreach (array_count_values(array_map(fn ($date) => substr($date, 0, 4), $dates)) as $year => $requestedDays) {
            $balance = self::balance($user, $year, $ignoredId, lock: true);
            $available = $balance['available'];
            if ($requestedDays > $available) {
                throw ValidationException::withMessages([
                    'end_date' => $available === 0 ? self::unavailableMessage($balance)
                        : "Kuota cuti tahunan {$year} yang tersedia untuk pengajuan ini adalah {$available} hari kerja. Periode yang dipilih membutuhkan {$requestedDays} hari kerja.",
                ]);
            }
        }
    }
    // AKHIR Saldo dan validasi kuota per tahun kalender

    // AWAL Periode yang dikunci pada form pegawai
    // Kirim tanggal kerja agar rentang lintas tahun tidak terkunci hanya karena menyentuh hari libur.
    public static function blockedWorkDates(User $user, ?int $ignoredId = null): array
    {
        $leavesByYear = [];
        foreach (self::quotaLeaves($user, $ignoredId)->get(self::BALANCE_COLUMNS) as $leave) {
            $firstYear = (int) substr($leave->start_date, 0, 4);
            $lastYear = (int) substr($leave->end_date, 0, 4);
            for ($year = $firstYear; $year <= $lastYear; $year++) {
                $leavesByYear[$year][] = $leave;
            }
        }
        ksort($leavesByYear);

        $blocked = [];
        foreach ($leavesByYear as $year => $leaves) {
            $balance = self::summarize($user, $year, $leaves);
            if ($balance['available'] === 0) {
                $start = self::date("{$year}-01-01");
                $end = self::date("{$year}-12-31");
                $blocked[] = [
                    'year' => (string) $year,
                    'message' => self::unavailableMessage($balance),
                    'dates' => self::scheduledDates($start, $end, WorkCalendar::holidays($start, $end), $user),
                ];
            }
        }

        return $blocked;
    }

    private static function unavailableMessage(array $balance): string
    {
        return $balance['remaining'] === 0
            ? "Maaf, jatah cuti kamu sudah habis untuk tahun {$balance['year']}."
            : "Jatah cuti tahun {$balance['year']} yang tersedia sudah dicadangkan untuk pengajuan yang menunggu persetujuan.";
    }
    // AKHIR Periode yang dikunci pada form pegawai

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
