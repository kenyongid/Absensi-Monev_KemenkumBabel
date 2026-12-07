<?php

namespace App\Http\Controllers;

use App\Models\Administration;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\MonevActivity;
use App\Models\OfficeSetting;
use App\Models\Role;
use App\Models\User;
use App\Support\WorkCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // AWAL Ringkasan kehadiran per tanggal
    // Periksa cakupan perusahaan pada HTML dan respons statistik.
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user->canMonitorAttendance()) {
            return redirect()->route('attendance.index');
        }

        $currentDate = Carbon::today(WorkCalendar::TIMEZONE)->toDateString();
        $date = $this->reportDate($request);
        $today = $date->toDateString();
        $holidays = WorkCalendar::holidays($date, $date);
        $isDayOff = WorkCalendar::isDayOff(WorkCalendar::schedule($date, $holidays));
        $statsOnly = $request->expectsJson();

        // Ambil semua pegawai Non-ASN
        $visibleEmployees = User::nonAsn()->visibleTo($user, $today)
            ->when($today === $currentDate, fn ($query) => $query->where(
                fn ($q) => $q->whereNull('disabled_at')
                    ->orWhereHas('attendances', fn ($attendance) => $attendance->where('date', $today)->whereNotNull('check_in_time'))
            ))->select('id');
        $employeeQuery = Employee::whereIn('user_id', $visibleEmployees);
        $employees = $statsOnly ? $employeeQuery->with('role')->get(['user_id', 'role_id']) : $employeeQuery->with(['user', 'role'])->get();

        // Ambil data absensi hari ini
        $attendancesToday = Attendance::where('date', $today)
            ->whereIn('user_id', $visibleEmployees)
            ->get($statsOnly ? ['user_id', 'status', 'check_in_time', 'check_in_status'] : ['*'])
            ->keyBy('user_id');

        // Ambil data izin/cuti yang disetujui dan aktif hari ini
        $leavesToday = \App\Support\OutsourcingHistory::records(Administration::where('status', 'approved'), $user, 'start_date', 'end_date')
            ->whereIn('user_id', $visibleEmployees)
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->get($statsOnly ? ['user_id', 'leave_category'] : ['*'])
            ->keyBy('user_id');

        // Ambil semua aktivitas monev hari ini dikelompokkan per user
        $monevQuery = MonevActivity::where('date', $today)
            ->when($user->role === 'outsourcing', fn ($query) => $query->whereIn('user_id', $visibleEmployees));
        $allMonevActivitiesToday = $statsOnly ? collect() : $monevQuery->with('user.employee.role')
            ->orderByDesc('time')->get();

        $monevActivitiesToday = $allMonevActivitiesToday->groupBy('user_id');

        // Klasifikasikan setiap karyawan: Masuk (Tepat Waktu & Telat), Sakit, Izin, atau Tanpa Keterangan (Alpha)
        $listMasuk = [];
        $listTepatWaktu = [];
        $listTelat = [];
        $listSakit = [];
        $listIzin = [];
        $listTanpaKeterangan = [];

        foreach ($employees as $emp) {
            $userId = $emp->user_id;
            $att = $attendancesToday->get($userId);
            $leave = $leavesToday->get($userId);
            $empActivities = $monevActivitiesToday->get($userId, collect());

            if ($att?->check_in_time && !in_array($att->status, ['izin', 'sakit'], true)) {
                // Pegawai Hadir / Masuk
                $isLate = ($att->check_in_status === 'terlambat' || $att->status === 'terlambat');
                $item = [
                    'employee' => $emp,
                    'attendance' => $att,
                    'leave' => null,
                    'is_late' => $isLate,
                    'status_label' => $isLate ? 'Terlambat' : 'Tepat Waktu',
                    'monev_activities' => $empActivities,
                ];

                $listMasuk[] = $item;
                if ($isLate) {
                    $listTelat[] = $item;
                } else {
                    $listTepatWaktu[] = $item;
                }
            } elseif (!$isDayOff || ($emp->role?->name === 'Satpam' && ($att || $leave))) {
                // Cek apakah Sakit atau Izin/Cuti
                // Prioritas: attendance status sakit/izin lebih spesifik dari leave category
                $attSakit = ($att && $att->status === 'sakit');
                $attIzin  = ($att && $att->status === 'izin');
                $leaveSakit = ($leave && $leave->leave_category === 'cuti_sakit');
                $leaveIzin  = ($leave && $leave->leave_category !== 'cuti_sakit');

                // Sakit didahulukan: att->status=sakit ATAU leave cuti_sakit (selama bukan override izin)
                $isSakit = $attSakit || ($leaveSakit && !$attIzin);
                // Izin: att->status=izin ATAU leave non-sakit (selama tidak sakit)
                $isIzin  = !$isSakit && ($attIzin || $leaveIzin);

                if ($isSakit) {
                    $listSakit[] = [
                        'employee' => $emp,
                        'attendance' => $att,
                        'leave' => $leave,
                        'category' => 'cuti_sakit',
                        'reason' => $leave ? $leave->description : ($att ? $att->notes : 'Izin Sakit (Surat Dokter)'),
                        'attachment' => $leave ? $leave->attachment : null,
                        'monev_activities' => $empActivities,
                    ];
                } elseif ($isIzin) {
                    $listIzin[] = [
                        'employee' => $emp,
                        'attendance' => $att,
                        'leave' => $leave,
                        'category' => $leave ? $leave->leave_category : ($att ? $att->status : 'izin'),
                        'reason' => $leave ? $leave->description : ($att ? $att->notes : 'Izin'),
                        'attachment' => $leave ? $leave->attachment : null,
                        'monev_activities' => $empActivities,
                    ];
                } else {
                    // Pegawai Tanpa Keterangan (Belum Absen / Alpha)
                    $listTanpaKeterangan[] = [
                        'employee' => $emp,
                        'attendance' => null,
                        'leave' => null,
                        'status_label' => 'Tanpa Keterangan',
                        'monev_activities' => $empActivities,
                    ];
                }
            }
        }

        // Statistik
        $stats = [
            'total_karyawan' => $employees->count(),
            'total_masuk' => count($listMasuk),
            'total_tepat_waktu' => count($listTepatWaktu),
            'total_telat' => count($listTelat),
            'total_sakit' => count($listSakit),
            'total_izin' => count($listIzin),
            'total_tanpa_keterangan' => count($listTanpaKeterangan),
            'total_monev_kegiatan' => $statsOnly ? $monevQuery->count() : $allMonevActivitiesToday->count(),
        ];

        if ($statsOnly) {
            return response()->json($stats)->header('Cache-Control', 'no-store');
        }

        if ($user->role === 'outsourcing') {
            $redact = fn ($item) => array_replace($item, ['reason' => '', 'attachment' => null]);
            $listSakit = array_map($redact, $listSakit);
            $listIzin = array_map($redact, $listIzin);
        }

        return view('dashboard', [
            'title' => 'Dashboard Monitoring Aktivitas Pegawai Non-ASN',
            'active' => 'dashboard',
            'today' => $date->locale('id')->translatedFormat('l, d F Y'),
            'todayDate' => $today,
            'currentDate' => $currentDate,
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'attendanceDivisions' => $employees->pluck('role')->filter()->unique('id')->sortBy('name'),
            'hasUnassignedDivision' => $employees->contains(fn ($employee) => !$employee->role),
            'dayOffLabel' => $isDayOff ? $holidays->get($today, 'Libur akhir pekan') : null,
            'office' => OfficeSetting::getActive(),
            'stats' => $stats,
            'listMasuk' => $listMasuk,
            'listTepatWaktu' => $listTepatWaktu,
            'listTelat' => $listTelat,
            'listSakit' => $listSakit,
            'listIzin' => $listIzin,
            'listTanpaKeterangan' => $listTanpaKeterangan,
            'allMonevActivitiesToday' => $allMonevActivitiesToday,
        ]);
    }
    // AKHIR Ringkasan kehadiran per tanggal

    // AWAL Laporan harian dan filter tanggal
    // Gunakan tanggal kerja yang sama dengan Ringkasan dan sertakan sidik dokumen.
    /**
     * Download / Cetak PDF Rekap Aktivitas Harian
     */
    public function printToday(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'supervisor'], true), 403);
        $date = $this->reportDate($request);
        $today = $date->toDateString();
        $holidays = WorkCalendar::holidays($date, $date);
        $isDayOff = WorkCalendar::isDayOff(WorkCalendar::schedule($date, $holidays));
        $office = OfficeSetting::getActive();
        $employees = Employee::nonAsn()->with(['user', 'role'])->get();

        $attendancesToday = Attendance::with(['user.employee.role'])
            ->whereDate('date', $today)
            ->get()
            ->keyBy('user_id');

        $leavesToday = Administration::with(['user.employee.role'])
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->get()
            ->keyBy('user_id');

        $monevActivitiesToday = MonevActivity::whereDate('date', $today)
            ->orderBy('time', 'asc')
            ->get()
            ->groupBy('user_id');

        $recap = [];
        foreach ($employees as $emp) {
            $userId = $emp->user_id;
            $att = $attendancesToday->get($userId);
            $leave = $leavesToday->get($userId);
            $empActivities = $monevActivitiesToday->get($userId, collect());

            if ($att?->check_in_time && !in_array($att->status, ['izin', 'sakit'], true)) {
                $status = 'Hadir (' . ($att->check_in_status === 'tepat_waktu' ? 'Tepat Waktu' : 'Terlambat') . ')';
                $keterangan = 'Masuk: ' . substr($att->check_in_time, 0, 5) . ($att->check_out_time ? ' | Pulang: ' . substr($att->check_out_time, 0, 5) : ' | Belum Pulang');
                if ($empActivities->isNotEmpty()) {
                    $keterangan .= ' - Monev: ' . $empActivities->count() . ' kegiatan tercatat';
                }
            } elseif ($isDayOff && ($emp->role?->name !== 'Satpam' || !$leave)) {
                $status = 'Libur Kerja';
                $keterangan = $holidays->get($today, 'Libur akhir pekan');
            } elseif ($leave) {
                $status = 'Izin: ' . ucfirst(str_replace('_', ' ', $leave->leave_category));
                $keterangan = $leave->description;
            } else {
                $status = 'Tanpa Keterangan (Alpha)';
                $keterangan = 'Belum melakukan absensi';
            }

            $recap[] = [
                'name' => $emp->user->name,
                'role' => $emp->role?->name ?? 'Non-ASN',
                'nik' => $emp->nik ?? '-',
                'phone' => $emp->phone_number ?? '-',
                'status' => $status,
                'keterangan' => $keterangan,
                'check_in' => $att?->check_in_time ? substr($att->check_in_time, 0, 5) : '-',
                'check_out' => $att?->check_out_time ? substr($att->check_out_time, 0, 5) : '-',
                'activities' => $empActivities,
            ];
        }

        // Tanda Tangan QR Code Digital untuk Laporan Harian
        $todayText = $date->locale('id')->translatedFormat('l, d F Y');
        return \App\Support\ReportVerification::render('attendance.print_today', [
            'title' => 'Laporan Harian Aktivitas Pegawai Non-ASN',
            'todayFormatted' => $todayText,
            'office' => $office,
            'recap' => $recap,
        ], 'daily', 120);
    }

    private function reportDate(Request $request): Carbon
    {
        $today = Carbon::today(WorkCalendar::TIMEZONE);
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:' . $today->toDateString()],
        ]);

        return isset($validated['date'])
            ? Carbon::parse($validated['date'], WorkCalendar::TIMEZONE)
            : $today;
    }
    // AKHIR Laporan harian dan filter tanggal
}
