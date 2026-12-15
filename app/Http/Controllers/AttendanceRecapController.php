<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\MonevActivity;
use App\Models\RecapRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\OutsourcingHistory;
use App\Support\ReportVerification;
use App\Support\SupervisorApproval;
use App\Support\WorkCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AttendanceRecapController extends Controller
{
    private const STATUS_PRIORITY = ['hadir' => 10, 'terlambat' => 20, 'sakit' => 30, 'izin' => 50];
    private const OTHER_STATUS_PRIORITY = 40;

    public function __construct()
    {
        $this->middleware('auth');
    }

    // AWAL Rekap di layar
    // Gabungkan presensi dan Monev per pegawai dan tanggal, lalu bagi hasil ke halaman.
    public function recap(Request $request)
    {
        $viewer = $request->user();
        $period = $this->recapPeriod($request);
        $statsQuery = $this->recapQuery(new Attendance, $period, $viewer);
        $attendanceQuery = (clone $statsQuery)
            ->when($period['statusFilter'], fn ($query, $status) => $query->where('status', $status));
        $activityQuery = $this->recapQuery(new MonevActivity, $period, $viewer);
        $statusCases = implode(' ', array_map(
            fn (int $priority) => "WHEN ? THEN {$priority}",
            self::STATUS_PRIORITY,
        ));
        $days = (clone $attendanceQuery)->toBase()->select('date', 'user_id')
            ->selectRaw('CASE status ' . $statusCases . ' ELSE ' . self::OTHER_STATUS_PRIORITY . ' END AS status_priority', array_keys(self::STATUS_PRIORITY));
        if (!$period['statusFilter']) {
            $days->unionAll((clone $activityQuery)->toBase()->select('date', 'user_id')->selectRaw('NULL AS status_priority'));
        }

        // MIN keeps the attendance status when the same date also has Monev.
        $today = Carbon::today(WorkCalendar::TIMEZONE)->toDateString();
        $rows = DB::query()->fromSub($days, 'recap_days')->select('date', 'user_id')
            ->selectRaw('COALESCE(MIN(status_priority), ?) AS sort_priority', [self::OTHER_STATUS_PRIORITY])
            ->groupBy('date', 'user_id')
            ->orderByRaw('CASE WHEN date = ? THEN 0 ELSE 1 END', [$today])
            ->orderByDesc('date')->orderBy('sort_priority')->orderBy('user_id')->paginate(15);
        $userIds = $rows->pluck('user_id')->unique();
        $dates = $rows->pluck('date')->unique();
        $attendances = $attendanceQuery->with('user.employee.role')->whereIn('user_id', $userIds)->whereIn('date', $dates)->get();
        $activities = (clone $activityQuery)->with('user.employee.role')->whereIn('user_id', $userIds)->whereIn('date', $dates)
            ->orderBy('time')->orderBy('id')->get();
        $rows->setCollection($this->recapRows($rows->getCollection(), $attendances, $activities));

        $totalRecords = (clone $statsQuery)->count();
        $totalHadir = (clone $statsQuery)->whereIn('status', ['hadir', 'terlambat'])->count();
        $totalTepatWaktu = (clone $statsQuery)->where('check_in_status', 'tepat_waktu')->count();
        $totalTerlambat = (clone $statsQuery)->where('check_in_status', 'terlambat')->count();
        $totalIzin = (clone $statsQuery)->where('status', 'izin')->count();
        $totalSakit = (clone $statsQuery)->where('status', 'sakit')->count();

        $employees = $period['canManageAll'] ? User::nonAsn()->visibleTo($viewer, $period['startDate'], $period['endDate'])->with('employee.role')->orderBy('name')->get() : collect();
        $recapRequest = $viewer->canSubmitAttendance()
            ? RecapRequest::where(['user_id' => $viewer->id, 'year' => $period['year'], 'month' => $period['month']])->first()
            : null;

        return view('attendance.recap', [
            ...$period,
            'title' => 'Rekapan Absensi & Monev Non-ASN',
            'active' => 'attendance_recap',
            'rows' => $rows,
            'employees' => $employees,
            'recapRequest' => $recapRequest,
            'canPrintApprovedRecap' => $recapRequest?->matchesCurrentRecap($viewer) ?? false,
            'stats' => [
                'total' => $totalRecords,
                'hadir' => $totalHadir,
                'tepat_waktu' => $totalTepatWaktu,
                'terlambat' => $totalTerlambat,
                'izin' => $totalIzin,
                'sakit' => $totalSakit,
                'monev' => $activityQuery->count(),
            ],
        ]);
    }
    // AKHIR Rekap di layar

    // AWAL Cetak rekap bulanan atau tahunan
    // Cetak pemantauan memakai verifikasi terbit. Cetak resmi memakai QR gambar penanda tangan.
    /**
     * Cetak Rekapan Absensi (Print View)
     */
    public function printRecap(Request $request)
    {
        abort_unless($request->user()->canMonitorAttendance(), 403, 'Ajukan persetujuan Supervisor untuk mencetak rekap pegawai.');

        return $this->renderRecap($request);
    }

    public function printApprovedRecap(Request $request, RecapRequest $recapRequest)
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin', 'supervisor'], true) || $actor->id === $recapRequest->user_id, 403);

        return DB::transaction(function () use ($request, $recapRequest) {
            $employee = User::nonAsn()->lockForUpdate()->findOrFail($recapRequest->user_id);
            $approval = RecapRequest::lockForUpdate()->findOrFail($recapRequest->id);
            abort_unless($approval->matchesCurrentRecap($employee), 409, 'Rekap belum disetujui atau isinya sudah berubah. Buka halaman Rekap untuk mengajukan persetujuan.');

            return $this->renderRecap($request, $approval);
        });
    }

    private function renderRecap(Request $request, ?RecapRequest $approval = null)
    {
        $viewer = $request->user();
        $period = $this->recapPeriod($request, allowYearly: true, approval: $approval);
        $roleId = $approval === null && $period['canManageAll']
            ? $request->validate(['role_id' => 'nullable|integer|exists:roles,id'])['role_id'] ?? null
            : null;
        $selectedRole = $roleId ? Role::find($roleId) : null;
        $employeesInRole = Employee::select('user_id')->where('role_id', $roleId);
        $targetUser = $period['selectedUserId'] ? User::nonAsn()->visibleTo($viewer, $period['startDate'], $period['endDate'])->with('employee.role')->find($period['selectedUserId']) : null;
        if ($viewer->role === 'outsourcing' && $period['selectedUserId']) {
            abort_unless($targetUser, 404);
        }
        $attendances = $this->recapQuery(new Attendance, $period, $viewer)->with('user')
            ->when($roleId, fn ($query) => $query->whereIn('user_id', $employeesInRole))
            ->when($period['statusFilter'], fn ($query, $status) => $query->where('status', $status))
            ->orderBy('date')->orderBy('id')->get();
        $activities = $this->recapQuery(new MonevActivity, $period, $viewer)->with('user')
            ->when($roleId, fn ($query) => $query->whereIn('user_id', $employeesInRole))
            ->orderBy('date')->orderBy('time')->orderBy('id')->get();
        $key = fn ($item) => $item->user_id . '_' . $item->date->toDateString();
        $days = $attendances->toBase();
        if ($period['statusFilter']) {
            $attendanceDays = $days->keyBy($key);
            $activities = $activities->filter(fn ($item) => $attendanceDays->has($key($item)));
        } else {
            $days = $days->concat($activities)->unique($key);
        }
        $today = Carbon::today(WorkCalendar::TIMEZONE)->toDateString();
        $days = $days->sortBy(fn ($day) => [
            $day->date->toDateString() !== $today,
            -(int) $day->date->format('Ymd'),
            self::STATUS_PRIORITY[$day->status ?? ''] ?? self::OTHER_STATUS_PRIORITY,
            $day->user_id,
        ])->values();
        $rows = $this->recapRows($days, $attendances, $activities);

        $document = [
            ...$period,
            'title' => $period['yearly'] ? 'Cetak Rekap Tahunan Kehadiran & Monev' : 'Cetak Rekap Bulanan Kehadiran & Monev',
            'rows' => $rows,
            'targetUser' => $targetUser,
            'selectedRole' => $selectedRole,
            'approval' => $approval,
        ];
        if (!$approval) {
            return ReportVerification::render('attendance.print', $document, 'recap', 120);
        }

        $signatureUrl = SupervisorApproval::signatureUrl($approval->signer_signature_path, 'attendance.recap-requests.signature', [
            'id' => $approval->id,
            'version' => $approval->signatureVersion(),
        ]);

        return response()->view('attendance.print', [
            ...$document,
            'signatureUrl' => $signatureUrl,
            'signatureQr' => $signatureUrl ? ReportVerification::qrSvg($signatureUrl, 125) : null,
        ])->header('Cache-Control', 'private, no-store');
    }
    // AKHIR Cetak rekap bulanan atau tahunan

    // AWAL Penyusun baris, periode, dan cakupan rekap
    // Jaga kompatibilitas catatan lama dan pembatasan riwayat perusahaan.
    private function recapRows(\Illuminate\Support\Collection $days, \Illuminate\Support\Collection $attendances, \Illuminate\Support\Collection $activities): \Illuminate\Support\Collection
    {
        $dayKey = fn ($item) => $item->user_id . '_' . Carbon::parse($item->date)->toDateString();
        $attendanceByDay = $attendances->keyBy($dayKey);
        $activitiesByDay = $activities->groupBy($dayKey);

        return $days->map(function ($day) use ($dayKey, $attendanceByDay, $activitiesByDay) {
            $key = $dayKey($day);
            $attendance = $attendanceByDay->get($key);
            $activities = $activitiesByDay->get($key, collect());
            if ($attendance && ($attendance->monev_activity || $attendance->monev_obstacle || $attendance->activity_photos)) {
                $activities = $activities->concat([(object) [
                    'time' => null,
                    'activity_description' => $attendance->monev_activity,
                    'obstacle' => $attendance->monev_obstacle,
                    'photos' => $attendance->activity_photos,
                ]]);
            }

            return [
                'date' => Carbon::parse($day->date),
                'user' => $attendance?->user ?? $activities->first()?->user,
                'attendance' => $attendance,
                'activities' => $activities,
            ];
        });
    }

    private function recapPeriod(Request $request, bool $allowYearly = false, ?RecapRequest $approval = null): array
    {
        $validated = $approval?->only(['year', 'month', 'user_id']) ?? $request->validate([
            'month' => ['nullable', Rule::in($allowYearly ? [...range(1, 12), 'all'] : range(1, 12))],
            'year' => 'nullable|integer|between:1900,9998',
            'user_id' => 'nullable|integer|min:1',
            'status' => 'nullable|in:hadir,terlambat,izin,sakit',
        ]);
        $now = Carbon::now(WorkCalendar::TIMEZONE);
        $yearly = ($validated['month'] ?? null) === 'all';
        $month = $yearly ? null : (int) ($validated['month'] ?? $now->month);
        $year = (int) ($validated['year'] ?? $now->year);
        $start = Carbon::create($year, $month ?? 1, 1, 0, 0, 0, WorkCalendar::TIMEZONE);
        $end = $yearly ? $start->copy()->endOfYear() : $start->copy()->endOfMonth();
        $holidays = WorkCalendar::holidays($start, $end);
        $daysOff = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if (WorkCalendar::isDayOff(WorkCalendar::schedule($date, $holidays))) {
                $daysOff[] = $date->toDateString();
            }
        }
        $user = $request->user();
        $canManageAll = $user->canMonitorAttendance();

        return [
            'month' => $month,
            'year' => $year,
            'yearly' => $yearly,
            'monthName' => $yearly ? 'Januari–Desember ' . $year : $start->locale('id')->translatedFormat('F Y'),
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
            'daysOff' => $daysOff,
            'canManageAll' => $canManageAll,
            'selectedUserId' => $canManageAll ? ($validated['user_id'] ?? null) : $user->id,
            'statusFilter' => $validated['status'] ?? null,
        ];
    }

    private function recapQuery(Attendance|MonevActivity $model, array $period, User $viewer): \Illuminate\Database\Eloquent\Builder
    {
        return OutsourcingHistory::records($model->newQuery(), $viewer)
            ->whereIn('user_id', User::nonAsn()->select('id'))
            ->when($model instanceof Attendance, fn ($query) => $query->where(
                fn ($query) => $query->where('status', '!=', 'alpha')->orWhereNotIn('date', $period['daysOff'])
            ))
            ->whereBetween('date', [$period['startDate'], $period['endDate']])
            ->when($period['selectedUserId'], fn ($query, $userId) => $query->where('user_id', $userId));
    }
    // AKHIR Penyusun baris, periode, dan cakupan rekap
}
