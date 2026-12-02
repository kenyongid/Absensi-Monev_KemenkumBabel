<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\MonevActivity;
use App\Models\OfficeSetting;
use App\Models\Role;
use App\Models\User;
use App\Support\SecurityShift;
use App\Support\WorkCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    private const CHECK_OUT_START_TIME = '16:00';
    private const MONEV_CLOSING_TIME = '15:30';
    private const MIN_CHECKOUT_ACTIVITIES = 5;

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Dashboard Presensi Harian Non-ASN
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $office = OfficeSetting::getActive();
        $schedule = WorkCalendar::todaySchedule($now);
        $month = $request->validate(['calendar_month' => 'nullable|date_format:Y-m'])['calendar_month'] ?? $now->format('Y-m');
        $calendarStart = Carbon::createFromFormat('!Y-m', $month, WorkCalendar::TIMEZONE);
        $calendarEnd = $calendarStart->copy()->endOfMonth();
        $holidays = WorkCalendar::holidays($calendarStart, $calendarEnd);
        $calendarAttendances = $user->canSubmitAttendance() ? Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
            ->get()->keyBy(fn (Attendance $record) => $record->date->toDateString()) : collect();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();
        $isSecurity = $user->canSubmitAttendance() && $this->isSecurity($user);
        $checkoutAttendance = $this->attendanceForCheckout($user, $now, $attendance, $isSecurity);
        $monevDate = $checkoutAttendance?->date->toDateString() ?? $today;
        $hasCheckedIn = (bool) $checkoutAttendance?->check_in_time;
        if (!$attendance?->check_in_time && $now->format('H:i') < SecurityShift::SCHEDULE['malam']['end']) {
            $attendance = $checkoutAttendance;
        }
        $checkoutOpensAt = $this->checkoutOpensAt($checkoutAttendance, $now, $office);

        // Ambil semua entri kegiatan monev hari ini
        if ($user->canMonitorAttendance()) {
            $todayActivities = MonevActivity::with(['user.employee.role'])
                ->when($user->role === 'outsourcing', fn ($query) => $query->whereIn('user_id', User::visibleTo($user)->select('id')))
                ->whereDate('date', $today)
                ->orderBy('time', 'desc')
                ->get();
        } else {
            $todayActivities = MonevActivity::where('user_id', $user->id)
                ->whereDate('date', $monevDate)
                ->orderBy('time', 'asc')
                ->get();
        }

        $activityCount = $todayActivities->count();
        $monevClosesAt = $this->monevClosesAt($checkoutAttendance, $now);
        $isBeforeClosingTime = !$monevClosesAt || $now->copy()->startOfMinute()->lte($monevClosesAt);
        $canSubmitMonev = $user->canSubmitAttendance() && $hasCheckedIn && $isBeforeClosingTime && ($activityCount < 10);

        // Cek pengajuan cuti pending atau yang sedang aktif hari ini untuk user
        $userPendingLeave = \App\Models\Administration::where('user_id', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        $todayApprovedLeave = \App\Models\Administration::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->first();

        return view('attendance.index', [
            'title' => $user->canMonitorAttendance() ? 'Monev dan Kalender Non-ASN' : 'Absensi & Monev Non-ASN',
            'active' => 'attendance',
            'user' => $user,
            'attendance' => $attendance,
            'office' => $office,
            'todayDate' => $today,
            'schedule' => $schedule,
            'attendanceClosed' => !$isSecurity && WorkCalendar::isDayOff($schedule),
            'calendarStart' => $calendarStart,
            'calendarEnd' => $calendarEnd,
            'holidays' => $holidays,
            'upcomingHolidays' => WorkCalendar::upcomingHolidays($now),
            'calendarAttendances' => $calendarAttendances,
            'today' => $now->locale('id')->translatedFormat('l, d F Y'),
            'todayActivities' => $todayActivities,
            'activityCount' => $activityCount,
            'isBeforeClosingTime' => $isBeforeClosingTime,
            'hasCheckedIn' => $hasCheckedIn,
            'canSubmitMonev' => $canSubmitMonev,
            'securityShifts' => $isSecurity ? SecurityShift::SCHEDULE : [],
            'checkoutAttendance' => $checkoutAttendance,
            'canCheckOut' => $now->gte($checkoutOpensAt),
            'checkOutStartTime' => $checkoutOpensAt->format('H:i'),
            'monevDate' => $monevDate,
            'monevClosingTime' => $monevClosesAt?->format('H:i'),
            'minCheckoutActivities' => self::MIN_CHECKOUT_ACTIVITIES,
            'userPendingLeave' => $userPendingLeave,
            'todayApprovedLeave' => $todayApprovedLeave,
        ]);
    }

    /**
     * Absen Masuk dengan Foto Wajah & Titik Lokasi Kantor
     */
    public function checkIn(Request $request)
    {
        $user = auth()->user();
        $isSecurity = $this->isSecurity($user);
        $now = Carbon::now(WorkCalendar::TIMEZONE);
        $isWfa = $this->validateAttendanceDay($request, $now, $isSecurity);
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'photo' => 'required|string|max:4194330',
            'shift' => $isSecurity ? ['required', 'string', Rule::in(array_keys(SecurityShift::SCHEDULE))] : ['exclude'],
        ], [
            'photo.required' => 'Foto wajah wajib diambil menggunakan kamera.',
            'latitude.required' => 'Titik lokasi GPS diperlukan untuk absensi.',
            'longitude.required' => 'Titik lokasi GPS diperlukan untuk absensi.',
            'shift.required' => 'Pilih shift untuk absen masuk.',
            'shift.in' => 'Pilihan shift tidak valid.',
        ]);

        $shift = $isSecurity ? $request->input('shift') : null;
        $shiftStart = $shift ? SecurityShift::startForCheckIn($shift, $now) : null;
        if ($shift && !$shiftStart) {
            $schedule = SecurityShift::SCHEDULE[$shift];
            $msg = "Absen masuk Shift {$schedule['label']} tersedia pukul {$schedule['start']}–{$schedule['end']} WIB.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Di Luar Jam Shift');
            return redirect()->back();
        }

        $today = ($shiftStart ?? $now)->toDateString();
        $office = OfficeSetting::getActive();

        // Cek apakah sudah absen masuk hari ini
        $existing = Attendance::where('user_id', $user->id)->whereDate('date', $today)->first();
        if ($existing && $existing->check_in_time) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda sudah melakukan absen masuk hari ini.'
                ], 422);
            }
            notify()->warning('Anda sudah melakukan absen masuk hari ini.', 'Info');
            return redirect()->back();
        }

        // Hitung jarak ke lokasi kantor (Haversine formula dalam meter)
        $distance = $this->calculateDistance(
            (float) $request->latitude,
            (float) $request->longitude,
            (float) $office->latitude,
            (float) $office->longitude
        );

        // Validasi radius kantor
        if (!$isWfa && $distance > $office->radius_meters) {
            $msg = "Absen Ditolak! Anda berada di luar radius kantor ({$distance} meter dari kantor). Batas toleransi maksimal adalah {$office->radius_meters} meter. Absensi hanya diterima di lokasi kantor.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Di Luar Area Kantor');
            return redirect()->back()->withInput();
        }

        // Simpan foto wajah dari base64
        $photoPath = $this->saveBase64Image($request->photo, 'attendance_checkin');

        // Tentukan status tepat waktu atau terlambat
        $isLate = $shiftStart
            ? SecurityShift::isLate($shiftStart, $now)
            : $now->gt($now->copy()->setTimeFromTimeString($office->check_in_end));
        $checkInStatus = $isLate ? 'terlambat' : 'tepat_waktu';
        $status = $isLate ? 'terlambat' : 'hadir';

        $employeeId = $user->employee ? $user->employee->id : null;

        $checkInData = [
            'employee_id' => $employeeId,
            'shift' => $shift,
            'check_in_time' => $now->toTimeString(),
            'check_in_photo' => $photoPath,
            'check_in_lat' => $request->latitude,
            'check_in_lng' => $request->longitude,
            'check_in_distance' => $distance,
            'check_in_status' => $checkInStatus,
            'status' => $status,
        ];
        try {
            DB::transaction(function () use ($user, $today, $checkInData) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $attendance = Attendance::firstOrNew(['user_id' => $user->id, 'date' => $today]);
                if ($attendance->check_in_time) {
                    throw ValidationException::withMessages(['attendance_id' => 'Anda sudah melakukan absen masuk untuk tanggal ini.']);
                }

                $attendance->fill($checkInData)->save();
            });
        } catch (\Throwable $error) {
            Storage::disk('employee-files')->delete($photoPath);
            throw $error;
        }

        $statusMsg = $checkInStatus === 'terlambat' ? ' (Terlambat)' : ' (Tepat Waktu)';
        $successMsg = 'Absen masuk berhasil direkam' . $statusMsg . ' pada jam ' . $now->format('H:i');

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $successMsg]);
        }

        notify()->success($successMsg, 'Berhasil');
        return redirect()->route('attendance.index');
    }

    /**
     * Absen Pulang Hanya dengan Foto Wajah & Validasi Titik Lokasi Kantor
     */
    public function checkOut(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $user = auth()->user();
        $isSecurity = $this->isSecurity($user);
        $isWfa = $this->validateAttendanceDay($request, $now, $isSecurity);
        $attendance = Attendance::where('user_id', $user->id)->whereDate('date', $now->toDateString())->first();
        $attendance = $this->attendanceForCheckout($user, $now, $attendance, $isSecurity);
        $submittedAttendance = $request->validate(['attendance_id' => 'sometimes|required|integer']);
        if (isset($submittedAttendance['attendance_id']) && (int) $submittedAttendance['attendance_id'] !== $attendance?->id) {
            throw ValidationException::withMessages(['attendance_id' => 'Data absensi sudah berubah. Muat ulang halaman sebelum absen pulang.']);
        }

        $office = OfficeSetting::getActive();
        $checkoutOpensAt = $this->checkoutOpensAt($attendance, $now, $office);
        if ($now->lt($checkoutOpensAt)) {
            $msg = 'Absen pulang dibuka mulai pukul ' . $checkoutOpensAt->format('H:i') . ' WIB.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Absen Pulang Belum Dibuka');
            return redirect()->back();
        }

        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'photo' => 'required|string|max:4194330',
        ], [
            'photo.required' => 'Foto wajah saat pulang wajib diambil menggunakan kamera.',
            'latitude.required' => 'Titik lokasi GPS diperlukan untuk absensi pulang.',
            'longitude.required' => 'Titik lokasi GPS diperlukan untuk absensi pulang.',
        ]);

        if (!$attendance || !$attendance->check_in_time) {
            $msg = 'Anda belum melakukan absen masuk hari ini.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Gagal');
            return redirect()->back();
        }

        if ($attendance->check_out_time) {
            $msg = 'Anda sudah melakukan absen pulang hari ini.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->warning($msg, 'Info');
            return redirect()->back();
        }

        if ($user->role !== 'admin') {
            $activityCount = MonevActivity::where('user_id', $user->id)
                ->whereDate('date', $attendance->date->toDateString())
                ->count();

            if ($activityCount < self::MIN_CHECKOUT_ACTIVITIES) {
                $minimum = self::MIN_CHECKOUT_ACTIVITIES;
                $msg = "Absen pulang memerlukan minimal {$minimum} kegiatan Monev. Baru {$activityCount} kegiatan tercatat.";
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                notify()->error($msg, 'Kegiatan Monev Belum Lengkap');
                return redirect()->back();
            }
        }

        // Cek Geofencing lokasi kantor saat pulang
        $distance = $this->calculateDistance(
            (float) $request->latitude,
            (float) $request->longitude,
            (float) $office->latitude,
            (float) $office->longitude
        );

        if (!$isWfa && $distance > $office->radius_meters) {
            $msg = "Absen Pulang Ditolak! Anda berada di luar radius kantor ({$distance} meter dari kantor). Batas toleransi adalah {$office->radius_meters} meter. Absen pulang hanya diterima di lokasi kantor.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Di Luar Area Kantor');
            return redirect()->back()->withInput();
        }

        // Simpan foto wajah pulang
        $photoPath = $this->saveBase64Image($request->photo, 'attendance_checkout');

        try {
            $updated = Attendance::whereKey($attendance->id)->whereNull('check_out_time')->update([
                'check_out_time' => $now->toTimeString(),
                'check_out_photo' => $photoPath,
                'check_out_lat' => $request->latitude,
                'check_out_lng' => $request->longitude,
                'check_out_distance' => $distance,
            ]);
            if (!$updated) {
                throw ValidationException::withMessages(['attendance_id' => 'Anda sudah melakukan absen pulang untuk shift ini.']);
            }
        } catch (\Throwable $error) {
            Storage::disk('employee-files')->delete($photoPath);
            throw $error;
        }

        $successMsg = 'Absen pulang berhasil diverifikasi dan disimpan pada jam ' . $now->format('H:i') . ' WIB.';

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $successMsg]);
        }

        notify()->success($successMsg, 'Berhasil Pulang');
        return redirect()->route('attendance.index');
    }

    private function validateAttendanceDay(Request $request, Carbon $now, bool $isSecurity): bool
    {
        $request->validate(['attendance_date' => ['required', Rule::in([$now->toDateString()])]], [
            'attendance_date.required' => 'Muat ulang halaman untuk membuka jadwal absensi hari ini.',
            'attendance_date.in' => 'Absensi hanya tersedia pada tanggal yang sedang berjalan (WIB). Muat ulang halaman.',
        ]);

        if ($isSecurity) {
            return false;
        }

        $schedule = WorkCalendar::todaySchedule($now);
        if (WorkCalendar::isDayOff($schedule)) {
            throw ValidationException::withMessages(['attendance_date' => 'Hari ini libur kerja. Absensi tidak dibuka.']);
        }

        return $schedule === 'wfa';
    }

    private function isSecurity(User $user): bool
    {
        return $user->employee?->role?->name === 'Satpam';
    }

    private function attendanceForCheckout(User $user, Carbon $now, ?Attendance $attendance, bool $isSecurity): ?Attendance
    {
        if (!$isSecurity) {
            return $attendance;
        }

        return Attendance::where('user_id', $user->id)
            ->whereDate('date', $now->copy()->subDay()->toDateString())
            ->where('shift', 'malam')
            ->whereNotNull('check_in_time')
            ->whereNull('check_out_time')
            ->first() ?? $attendance;
    }

    private function checkoutOpensAt(?Attendance $attendance, Carbon $now, OfficeSetting $office): Carbon
    {
        $shift = $attendance?->shift;
        if (!isset(SecurityShift::SCHEDULE[$shift])) {
            return $now->copy()->setTimeFromTimeString(max(self::CHECK_OUT_START_TIME, $office->check_out_start));
        }

        $date = Carbon::parse($attendance->date->toDateString(), $now->timezone);
        return SecurityShift::endsAt($shift, $date);
    }

    private function monevClosesAt(?Attendance $attendance, Carbon $now): ?Carbon
    {
        if ($attendance?->shift === 'malam' && !$attendance->check_out_time) {
            return null;
        }

        if (isset(SecurityShift::SCHEDULE[$attendance?->shift])) {
            $date = Carbon::parse($attendance->date->toDateString(), $now->timezone);
            return SecurityShift::endsAt($attendance->shift, $date);
        }

        return $now->copy()->setTimeFromTimeString(self::MONEV_CLOSING_TIME);
    }

    /**
     * Simpan Kegiatan Monev Harian Pegawai (Maks 10 kegiatan per hari)
     */
    public function storeMonev(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $user = auth()->user();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $now->toDateString())
            ->first();
        $attendance = $this->attendanceForCheckout($user, $now, $attendance, $this->isSecurity($user));

        if (!$attendance?->check_in_time) {
            $msg = 'Lakukan absen masuk hari ini untuk mengisi aktivitas Monev.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Absen Masuk Diperlukan');
            return redirect()->back();
        }

        // 1. Validasi Batas Waktu Pengisian
        $monevClosesAt = $this->monevClosesAt($attendance, $now);
        if ($monevClosesAt && $now->copy()->startOfMinute()->gt($monevClosesAt)) {
            $msg = 'Batas waktu pengisian kegiatan Monev adalah pukul ' . $monevClosesAt->format('H:i') . ' WIB.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Waktu Berakhir');
            return redirect()->back();
        }

        // 2. Validasi Kuota Maksimal 10 Kegiatan Per Hari
        $monevDate = $attendance->date->toDateString();
        $existingCount = MonevActivity::where('user_id', $user->id)
            ->whereDate('date', $monevDate)
            ->count();

        if ($existingCount >= 10) {
            $msg = 'Anda telah mencapai batas kuota maksimal 10 kegiatan untuk hari ini.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Batas Kuota Tercapai');
            return redirect()->back();
        }

        $validated = $request->validate([
            'activity_description' => 'required|string|min:5',
            'obstacle' => 'nullable|string',
            'activity_photos' => 'nullable|array|max:3',
            'activity_photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'activity_description.required' => 'Uraian aktivitas kegiatan pekerjaan wajib diisi.',
            'activity_description.min' => 'Uraian aktivitas minimal 5 karakter.',
            'activity_photos.max' => 'Maksimal hanya dapat melampirkan 3 foto kegiatan.',
        ]);

        // Simpan bukti foto kegiatan (maksimal 3 foto)
        $photoPaths = [];
        if ($request->hasFile('activity_photos')) {
            $files = array_slice($request->file('activity_photos'), 0, 3);
            foreach ($files as $file) {
                $path = $file->store('monev_activity_photos', 'employee-files');
                $photoPaths[] = $path;
            }
        }

        MonevActivity::create([
            'user_id' => $user->id,
            'date' => $monevDate,
            'time' => $now->toTimeString(),
            'activity_description' => $validated['activity_description'],
            'obstacle' => $request->input('obstacle', 'Tidak ada kendala'),
            'photos' => $photoPaths,
        ]);

        $newCount = $existingCount + 1;
        $successMsg = "Kegiatan #{$newCount} berhasil dicatat (Total: {$newCount} dari 10 kegiatan).";

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $successMsg]);
        }

        notify()->success($successMsg, 'Tersimpan');
        return redirect()->route('attendance.index');
    }

    /**
     * Hapus Entri Kegiatan Monev Harian
     */
    public function destroyMonev($id)
    {
        $activity = MonevActivity::findOrFail($id);
        $user = auth()->user();

        if ($user->role !== 'admin' && $activity->user_id !== $user->id) {
            abort(403);
        }

        // Hapus foto jika ada
        if (!empty($activity->photos)) {
            foreach ($activity->photos as $p) {
                if (Storage::disk('employee-files')->exists($p)) {
                    Storage::disk('employee-files')->delete($p);
                }
            }
        }

        $activity->delete();
        notify()->success('Entri kegiatan berhasil dihapus.', 'Berhasil');
        return redirect()->back();
    }

    /**
     * Rekapan Absensi Karyawan Non-ASN
     */
    public function recap(Request $request)
    {
        $viewer = $request->user();
        $period = $this->recapPeriod($request);
        $statsQuery = $this->recapQuery(new Attendance, $period, $viewer);
        $attendanceQuery = (clone $statsQuery)
            ->when($period['statusFilter'], fn ($query, $status) => $query->where('status', $status));
        $activityQuery = $this->recapQuery(new MonevActivity, $period, $viewer);
        $days = (clone $attendanceQuery)->toBase()->select('date', 'user_id')->distinct();
        if (!$period['statusFilter']) {
            $days->union((clone $activityQuery)->toBase()->select('date', 'user_id'));
        }

        $rows = DB::query()->fromSub($days, 'recap_days')->orderByDesc('date')->orderBy('user_id')->paginate(15);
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

        $employees = $period['canManageAll'] ? User::nonAsn()->visibleTo($viewer)->with('employee.role')->orderBy('name')->get() : collect();

        return view('attendance.recap', [
            ...$period,
            'title' => 'Rekapan Absensi & Monev Non-ASN',
            'active' => 'attendance_recap',
            'rows' => $rows,
            'employees' => $employees,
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

    /**
     * Cetak Rekapan Absensi (Print View)
     */
    public function printRecap(Request $request)
    {
        $viewer = $request->user();
        $period = $this->recapPeriod($request, allowYearly: true);
        $roleId = $period['canManageAll']
            ? $request->validate(['role_id' => 'nullable|integer|exists:roles,id'])['role_id'] ?? null
            : null;
        $selectedRole = $roleId ? Role::find($roleId) : null;
        $employeesInRole = Employee::select('user_id')->where('role_id', $roleId);
        $targetUser = $period['selectedUserId'] ? User::nonAsn()->visibleTo($viewer)->with('employee.role')->find($period['selectedUserId']) : null;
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
        $rows = $this->recapRows($days->sortBy([
            ['date', 'asc'], ['user_id', 'asc'],
        ])->values(), $attendances, $activities);
        $office = OfficeSetting::getActive();

        return view('attendance.print', [
            ...$period,
            'title' => $period['yearly'] ? 'Cetak Rekap Tahunan Kehadiran & Monev' : 'Cetak Rekap Bulanan Kehadiran & Monev',
            'rows' => $rows,
            'office' => $office,
            'targetUser' => $targetUser,
            'selectedRole' => $selectedRole,
            ...\App\Support\ReportVerification::make('recap', 120),
        ]);
    }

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

    private function recapPeriod(Request $request, bool $allowYearly = false): array
    {
        $validated = $request->validate([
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
        return $model->newQuery()
            ->whereIn('user_id', User::nonAsn()->visibleTo($viewer)->select('id'))
            ->when($model instanceof Attendance, fn ($query) => $query->where(
                fn ($query) => $query->where('status', '!=', 'alpha')->orWhereNotIn('date', $period['daysOff'])
            ))
            ->whereBetween('date', [$period['startDate'], $period['endDate']])
            ->when($period['selectedUserId'], fn ($query, $userId) => $query->where('user_id', $userId));
    }

    /**
     * Pengaturan Titik Lokasi Kantor
     */
    public function settings()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $office = OfficeSetting::getActive();

        return view('attendance.settings', [
            'title' => 'Pengaturan Lokasi Kantor Non-ASN',
            'active' => 'attendance_settings',
            'office' => $office,
        ]);
    }

    /**
     * Simpan Pengaturan Titik Lokasi Kantor
     */
    public function updateSettings(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'office_name' => 'required|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meters' => 'required|integer|min:20|max:5000',
            'check_in_start' => 'required|date_format:H:i,H:i:s',
            'check_in_end' => 'required|date_format:H:i,H:i:s',
            'check_out_start' => 'required|date_format:H:i,H:i:s',
        ]);

        $office = OfficeSetting::getActive();
        $office->update($validated);

        notify()->success('Titik lokasi kantor dan ketentuan presensi berhasil diperbarui.', 'Berhasil');
        return redirect()->route('attendance.settings');
    }

    public function saveHoliday(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9998-12-31',
            'name' => 'required|string|max:255',
        ]);

        DB::table('attendance_holidays')->upsert([$validated], ['date'], ['name']);

        return redirect()->route('attendance.index', ['calendar_month' => substr($validated['date'], 0, 7)])
            ->with('holiday_message', 'Hari libur berhasil disimpan.');
    }

    public function deleteHoliday(Request $request, string $date)
    {
        abort_unless($request->user()->role === 'admin', 403);
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        abort_unless(checkdate($month, $day, $year), 404);
        DB::table('attendance_holidays')->where('date', $date)->delete();

        return redirect()->route('attendance.index', ['calendar_month' => substr($date, 0, 7)])
            ->with('holiday_message', 'Hari libur berhasil dihapus.');
    }

    /**
     * Kalibrasi cepat titik lokasi kantor ke koordinat GPS perangkat saat ini
     */
    public function calibrateOffice(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meters' => 'nullable|integer|min:50|max:5000',
        ]);

        $office = OfficeSetting::getActive();
        $office->update([
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'radius_meters' => $validated['radius_meters'] ?? $office->radius_meters,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Titik lokasi kantor berhasil disesuaikan dengan posisi GPS Anda.',
            'office' => $office,
        ]);
    }

    /**
     * Detail Modal Monev
     */
    public function getMonevDetail($id)
    {
        $viewer = auth()->user();
        $attendance = Attendance::with(['user.employee.role'])
            ->when($viewer->role === 'outsourcing', fn ($query) => $query->whereIn('user_id', User::visibleTo($viewer)->select('id')))
            ->findOrFail($id);

        if (!auth()->user()->canMonitorAttendance() && $attendance->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $activities = MonevActivity::where('user_id', $attendance->user_id)
            ->whereDate('date', $attendance->date)
            ->orderBy('time', 'asc')
            ->get();

        $formattedActivities = $activities->map(function ($act, $idx) {
            return [
                'index' => $idx + 1,
                'time' => Carbon::parse($act->time)->format('H:i'),
                'activity_description' => $act->activity_description,
                'obstacle' => $act->obstacle ?? 'Tidak ada kendala',
                'photos' => collect($act->photos ?? [])->map(fn($p) => route('photo.preview', ['path' => $p, 'original' => 1]))->values(),
            ];
        });

        return response()->json([
            'id' => $attendance->id,
            'name' => $attendance->user->name,
            'role' => $attendance->user->employee?->role?->name ?? 'Pegawai Non-ASN',
            'date' => Carbon::parse($attendance->date)->translatedFormat('l, d F Y'),
            'check_in_time' => $attendance->check_in_time ? Carbon::parse($attendance->check_in_time)->format('H:i') : '-',
            'check_in_photo' => $attendance->check_in_photo ? route('photo.preview', ['path' => $attendance->check_in_photo, 'original' => 1]) : null,
            'check_in_distance' => $attendance->check_in_distance,
            'check_out_time' => $attendance->check_out_time ? Carbon::parse($attendance->check_out_time)->format('H:i') : '-',
            'check_out_photo' => $attendance->check_out_photo ? route('photo.preview', ['path' => $attendance->check_out_photo, 'original' => 1]) : null,
            'check_out_distance' => $attendance->check_out_distance,
            'monev_activity' => $attendance->monev_activity ?? ($activities->first()?->activity_description ?? 'Belum ada uraian aktivitas.'),
            'monev_obstacle' => $attendance->monev_obstacle ?? ($activities->first()?->obstacle ?? 'Tidak ada kendala.'),
            'activity_photos' => collect($attendance->activity_photos ?? [])->map(fn($p) => route('photo.preview', ['path' => $p, 'original' => 1]))->values(),
            'status' => $attendance->status,
            'total_activities' => $activities->count(),
            'activities' => $formattedActivities,
        ]);
    }

    /**
     * Hitung Jarak dua koordinat GPS menggunakan formula Haversine (hasil dalam Meter)
     */
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000; // Radius bumi dalam meter

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }

    /**
     * Simpan base64 string gambar ke storage disk public
     */
    private function saveBase64Image(string $base64Data, string $folder): string
    {
        $data = preg_replace('/^data:image\/[\w.+-]+;base64,/i', '', $base64Data);
        $decodedData = base64_decode($data, true);
        $image = $decodedData ? @getimagesizefromstring($decodedData) : false;
        $extension = match ($image[2] ?? null) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => null,
        };
        if (!$extension || strlen($decodedData) > 3 * 1024 * 1024) {
            throw ValidationException::withMessages(['photo' => 'Ambil ulang foto dalam format JPG, PNG, atau WebP dengan ukuran maksimal 3 MB.']);
        }

        $fileName = $folder . '/' . Str::random(30) . '.' . $extension;
        if (!Storage::disk('employee-files')->put($fileName, $decodedData)) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Coba kirim ulang.']);
        }

        return $fileName;
    }
}
