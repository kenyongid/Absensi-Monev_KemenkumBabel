<?php

namespace App\Http\Controllers;

use App\Models\Administration;
use App\Models\Attendance;
use App\Models\MonevActivity;
use App\Models\OfficeSetting;
use App\Models\User;
use App\Support\SecurityShift;
use App\Support\WorkCalendar;
use App\Support\OutsourcingHistory;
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
    private const MIN_CHECKOUT_ACTIVITIES = 5;

    public function __construct()
    {
        $this->middleware('auth');
    }

    // AWAL Halaman absensi, kalender, dan agenda
    // Siapkan data menurut peran. Agenda Kanwil dikhususkan untuk akun internal.
    /**
     * Dashboard Presensi Harian Non-ASN
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $now = Carbon::now(WorkCalendar::TIMEZONE);
        $today = $now->toDateString();
        $office = OfficeSetting::getActive();
        $schedule = WorkCalendar::todaySchedule($now);
        $month = $request->validate(['calendar_month' => 'nullable|date_format:Y-m'])['calendar_month'] ?? $now->format('Y-m');
        $calendarStart = Carbon::createFromFormat('!Y-m', $month, WorkCalendar::TIMEZONE);
        $calendarEnd = $calendarStart->copy()->endOfMonth();
        $holidays = WorkCalendar::holidays($calendarStart, $calendarEnd);
        $commemorations = WorkCalendar::commemorationsForMonth($calendarStart);
        $agendas = $user->role === 'outsourcing' ? collect() : DB::table('attendance_agendas')
            ->whereBetween('date', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
            ->orderBy('date')->get()->keyBy('date');
        $calendarAttendances = $user->canSubmitAttendance() ? Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
            ->get()->keyBy(fn (Attendance $record) => $record->date->toDateString()) : collect();
        $approvedLeaves = Administration::where('user_id', $user->id)->where('status', 'approved');
        $calendarLeaves = $user->canSubmitAttendance() ? (clone $approvedLeaves)
            ->where('start_date', '<=', $calendarEnd->toDateString())
            ->where('end_date', '>=', $calendarStart->toDateString())
            ->get(['start_date', 'end_date', 'leave_category', 'approved_work_dates']) : collect();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();
        $isSecurity = $user->canSubmitAttendance() && $this->isSecurity($user);
        $checkoutAttendance = $this->attendanceForCheckout($user, $now, $attendance, $isSecurity);
        $monevDate = $checkoutAttendance?->date->toDateString() ?? $today;
        $hasCheckedIn = (bool) $checkoutAttendance?->check_in_time;
        $checkOutOpensAt = $this->checkOutOpensAt($checkoutAttendance, $now, $office);
        if (!$attendance?->check_in_time && $checkoutAttendance?->check_in_time && $now->lt($checkOutOpensAt)) {
            $attendance = $checkoutAttendance;
        }
        $checkInOpensAt = $this->checkInOpensAt($now, $office);
        $checkInClosesAt = $this->checkOutOpensAt(null, $now, $office);

        // Ambil semua entri kegiatan monev hari ini
        if ($user->canMonitorAttendance()) {
            $todayActivities = OutsourcingHistory::records(MonevActivity::with(['user.employee.role']), $user)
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
        $isBeforeClosingTime = !$checkoutAttendance?->check_out_time && $now->copy()->startOfSecond()->lte($monevClosesAt);
        $canSubmitMonev = $user->canSubmitAttendance() && $hasCheckedIn && $isBeforeClosingTime
            && !in_array($checkoutAttendance?->status, ['izin', 'sakit'], true) && $activityCount < 10;

        // Cek pengajuan cuti pending atau yang sedang aktif hari ini untuk user
        $userPendingLeave = Administration::where('user_id', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        $todayApprovedLeave = $approvedLeaves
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
            'attendanceClosed' => !$isSecurity && WorkCalendar::isDayOff($schedule),
            'calendarStart' => $calendarStart,
            'calendarEnd' => $calendarEnd,
            'holidays' => $holidays,
            'commemorations' => $commemorations,
            'agendas' => $agendas,
            // Kalender dan pengelolaan admin tetap memakai data sebulan penuh.
            'announcedCommemorations' => $user->role === 'admin' ? $commemorations : $commemorations->filter(fn ($events, $date) => $date >= $today),
            'announcedAgendas' => $user->role === 'admin' ? $agendas : $agendas->filter(fn ($agenda, $date) => $date >= $today),
            'upcomingHolidays' => WorkCalendar::upcomingHolidays($now),
            'calendarAttendances' => $calendarAttendances,
            'calendarLeaves' => $calendarLeaves,
            'today' => $now->locale('id')->translatedFormat('l, d F Y'),
            'todayActivities' => $todayActivities,
            'activityCount' => $activityCount,
            'isBeforeClosingTime' => $isBeforeClosingTime,
            'hasCheckedIn' => $hasCheckedIn,
            'canSubmitMonev' => $canSubmitMonev,
            'securityShifts' => $isSecurity ? SecurityShift::SCHEDULE : [],
            'checkInShift' => SecurityShift::details($attendance?->shift),
            'checkOutShift' => SecurityShift::details($checkoutAttendance?->shift),
            'checkoutAttendance' => $checkoutAttendance,
            'canCheckIn' => $isSecurity || $now->gte($checkInOpensAt),
            'checkInClosed' => !$isSecurity && $now->gte($checkInClosesAt),
            'checkInStartTime' => $checkInOpensAt->format('H:i'),
            'checkInClosingTime' => $checkInClosesAt->format('H:i'),
            'canCheckOut' => $now->gte($checkOutOpensAt),
            'checkOutStartTime' => $checkOutOpensAt->format('H:i'),
            'monevDate' => $monevDate,
            'monevClosingTime' => $monevClosesAt?->format('H:i'),
            'minCheckoutActivities' => self::MIN_CHECKOUT_ACTIVITIES,
            'userPendingLeave' => $userPendingLeave,
            'todayApprovedLeave' => $todayApprovedLeave,
        ]);
    }
    // AKHIR Halaman absensi, kalender, dan agenda

    // AWAL Absen masuk
    // Periksa jadwal, izin aktif, foto, dan radius sebelum menyimpan presensi.
    /**
     * Absen Masuk dengan Foto Wajah & Titik Lokasi Kantor
     */
    public function checkIn(Request $request)
    {
        $user = auth()->user();
        $isSecurity = $this->isSecurity($user);
        $now = Carbon::now(WorkCalendar::TIMEZONE);
        $this->validateAttendanceDay($request, $now, $isSecurity);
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
        $checkInOpensAt = $this->checkInOpensAt($now, $office);
        if (!$isSecurity && $now->lt($checkInOpensAt)) {
            throw ValidationException::withMessages([
                'check_in_start' => 'Absen masuk dibuka mulai pukul ' . $checkInOpensAt->format('H:i') . ' WIB.',
            ]);
        }
        $checkInClosesAt = $this->checkOutOpensAt(null, $now, $office);
        if (!$isSecurity && $now->gte($checkInClosesAt)) {
            throw ValidationException::withMessages([
                'check_in_start' => 'Absen masuk sudah ditutup pukul ' . $checkInClosesAt->format('H:i') . ' WIB.',
            ]);
        }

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
        if ($distance > $office->radius_meters) {
            $msg = "Absen Ditolak! Anda berada di luar radius kantor ({$distance} meter dari kantor). Batas toleransi maksimal adalah {$office->radius_meters} meter. Absensi hanya diterima di lokasi kantor.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Di Luar Area Kantor');
            return redirect()->back();
        }

        // Simpan foto wajah dari base64
        $photoPath = $this->saveBase64Image($request->photo, 'attendance_checkin');

        $onTimeUntil = $now->copy()->setTimeFromTimeString($office->check_in_end);
        $isLate = $shiftStart
            ? SecurityShift::isLate($shiftStart, $now)
            : $now->copy()->startOfSecond()->gt($onTimeUntil);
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
                $attendance = Attendance::where('user_id', $user->id)->whereDate('date', $today)->first()
                    ?? new Attendance(['user_id' => $user->id, 'date' => $today]);
                if ($attendance->check_in_time) {
                    throw ValidationException::withMessages(['attendance_id' => 'Anda sudah melakukan absen masuk untuk tanggal ini.']);
                }
                $this->ensureNoApprovedLeave($user->id, $today);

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
    // AKHIR Absen masuk

    // AWAL Absen pulang
    // Gunakan catatan shift yang tepat dan periksa ulang syarat Monev dalam transaksi.
    /**
     * Absen Pulang Hanya dengan Foto Wajah & Validasi Titik Lokasi Kantor
     */
    public function checkOut(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $user = auth()->user();
        $isSecurity = $this->isSecurity($user);
        $this->validateAttendanceDay($request, $now, $isSecurity);
        $attendance = Attendance::where('user_id', $user->id)->whereDate('date', $now->toDateString())->first();
        $attendance = $this->attendanceForCheckout($user, $now, $attendance, $isSecurity);
        $submittedAttendance = $request->validate(['attendance_id' => 'sometimes|required|integer']);
        if (isset($submittedAttendance['attendance_id']) && (int) $submittedAttendance['attendance_id'] !== $attendance?->id) {
            throw ValidationException::withMessages(['attendance_id' => 'Data absensi sudah berubah. Muat ulang halaman sebelum absen pulang.']);
        }

        $office = OfficeSetting::getActive();
        $checkOutOpensAt = $this->checkOutOpensAt($attendance, $now, $office);
        if ($now->lt($checkOutOpensAt)) {
            $msg = 'Absen pulang dibuka mulai pukul ' . $checkOutOpensAt->format('H:i') . ' WIB.';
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

        if ($distance > $office->radius_meters) {
            $msg = "Absen Pulang Ditolak! Anda berada di luar radius kantor ({$distance} meter dari kantor). Batas toleransi adalah {$office->radius_meters} meter. Absen pulang hanya diterima di lokasi kantor.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            notify()->error($msg, 'Di Luar Area Kantor');
            return redirect()->back();
        }

        // Simpan foto wajah pulang
        $photoPath = $this->saveBase64Image($request->photo, 'attendance_checkout');

        try {
            DB::transaction(function () use ($attendance, $request, $user, $now, $photoPath, $distance) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $date = $attendance->date->toDateString();
                $this->ensureNoApprovedLeave($user->id, $date);
                $activityCount = MonevActivity::where('user_id', $user->id)->whereDate('date', $date)->count();
                if ($activityCount < self::MIN_CHECKOUT_ACTIVITIES) {
                    throw ValidationException::withMessages(['attendance_id' => 'Jumlah kegiatan Monev belum memenuhi syarat absen pulang.']);
                }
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
            });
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
    // AKHIR Absen pulang

    // AWAL Aturan kalender, jam, shift, dan Monev
    // Batas tepat waktu menentukan keterlambatan. Shift malam dapat melewati tengah malam.
    private function validateAttendanceDay(Request $request, Carbon $now, bool $isSecurity): void
    {
        $request->validate(['attendance_date' => ['required', Rule::in([$now->toDateString()])]], [
            'attendance_date.required' => 'Muat ulang halaman untuk membuka jadwal absensi hari ini.',
            'attendance_date.in' => 'Absensi hanya tersedia pada tanggal yang sedang berjalan (WIB). Muat ulang halaman.',
        ]);

        if ($isSecurity) {
            return;
        }

        $holidays = WorkCalendar::holidays($now, $now);
        if (!WorkCalendar::worksOn($now, $holidays, $isSecurity)) {
            throw ValidationException::withMessages(['attendance_date' => 'Hari ini libur kerja. Absensi tidak dibuka.']);
        }
    }

    private function isSecurity(User $user): bool
    {
        return $user->employee?->role?->name === 'Satpam';
    }

    private function ensureNoApprovedLeave(int $userId, string $date): void
    {
        if (\App\Models\Administration::where('user_id', $userId)->where('status', 'approved')
            ->where('start_date', '<=', $date)->where('end_date', '>=', $date)->exists()) {
            throw ValidationException::withMessages(['attendance_id' => 'Tanggal ini sudah tercakup izin atau cuti yang disetujui. Hubungi Supervisor untuk koreksi.']);
        }
    }

    private function attendanceForCheckout(User $user, Carbon $now, ?Attendance $attendance, bool $isSecurity): ?Attendance
    {
        if (!$isSecurity) {
            return $attendance;
        }

        $previousDate = $now->copy()->subDay()->startOfDay();
        if ($attendance?->check_in_time || $now->gt(SecurityShift::endsAt('malam_12', $previousDate)->addMinutes(SecurityShift::NIGHT_CHECKOUT_GRACE_MINUTES))) {
            return $attendance;
        }

        $previous = Attendance::where('user_id', $user->id)
            ->whereDate('date', $previousDate->toDateString())
            ->whereIn('shift', SecurityShift::overnightCodes())
            ->whereNotNull('check_in_time')
            ->whereNull('check_out_time')
            ->first();

        if ($previous && $now->lte(SecurityShift::endsAt($previous->shift, $previousDate)->addMinutes(SecurityShift::NIGHT_CHECKOUT_GRACE_MINUTES))) {
            return $previous;
        }

        return $attendance;
    }

    private function checkInOpensAt(Carbon $now, OfficeSetting $office): Carbon
    {
        return $now->copy()->setTimeFromTimeString($office->check_in_start);
    }

    private function checkOutOpensAt(?Attendance $attendance, Carbon $now, OfficeSetting $office): Carbon
    {
        $shift = $attendance?->shift;
        if (!SecurityShift::details($shift)) {
            return $now->copy()->setTimeFromTimeString(WorkCalendar::checkoutTime($now, $office->check_out_start));
        }

        $date = Carbon::parse($attendance->date->toDateString(), $now->timezone);
        return SecurityShift::endsAt($shift, $date);
    }

    private function monevClosesAt(?Attendance $attendance, Carbon $now): Carbon
    {
        if (SecurityShift::details($attendance?->shift)) {
            $date = Carbon::parse($attendance->date->toDateString(), $now->timezone);
            $end = SecurityShift::endsAt($attendance->shift, $date);
            return in_array($attendance->shift, SecurityShift::overnightCodes(), true)
                ? $end->addMinutes(SecurityShift::NIGHT_CHECKOUT_GRACE_MINUTES)
                : $end;
        }

        $date = $attendance ? Carbon::parse($attendance->date->toDateString(), $now->timezone) : $now->copy();
        return $date->setTimeFromTimeString(WorkCalendar::monevEndTime($date));
    }

    private function ensureMonevIsOpen(?Attendance $attendance, Carbon $now): void
    {
        if (!$attendance?->check_in_time || $attendance->check_out_time
            || $now->copy()->startOfSecond()->gt($this->monevClosesAt($attendance, $now))) {
            throw ValidationException::withMessages(['attendance_id' => 'Monev hanya dapat diubah selama jam pengisian dan sebelum absen pulang.']);
        }
        $this->ensureNoApprovedLeave($attendance->user_id, $attendance->date->toDateString());
    }
    // AKHIR Aturan kalender, jam, shift, dan Monev

    // AWAL Simpan, hapus, dan tampilkan Monev
    // Pertahankan pemeriksaan kepemilikan, batas waktu, dan cakupan perusahaan.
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

        $photoPaths = [];
        try {
            $newCount = DB::transaction(function () use ($request, $user, $attendance, $validated, &$photoPaths) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $record = Attendance::findOrFail($attendance->id);
                $now = Carbon::now(WorkCalendar::TIMEZONE);
                $this->ensureMonevIsOpen($record, $now);
                $date = $record->date->toDateString();
                $count = MonevActivity::where('user_id', $user->id)->where('date', $date)->count();
                if ($count >= 10) {
                    throw ValidationException::withMessages(['attendance_id' => 'Maksimal 10 kegiatan Monev per hari.']);
                }

                foreach ($request->file('activity_photos', []) as $file) {
                    $path = $file->store('monev_activity_photos', 'employee-files');
                    if (!$path) {
                        throw ValidationException::withMessages(['activity_photos' => 'Foto gagal disimpan. Silakan coba lagi.']);
                    }
                    $photoPaths[] = $path;
                }

                MonevActivity::create([
                    'user_id' => $user->id,
                    'date' => $date,
                    'time' => $now->toTimeString(),
                    'activity_description' => $validated['activity_description'],
                    'obstacle' => $validated['obstacle'] ?? 'Tidak ada kendala',
                    'photos' => $photoPaths,
                ]);

                return $count + 1;
            });
        } catch (\Throwable $exception) {
            Storage::disk('employee-files')->delete($photoPaths);
            throw $exception;
        }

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
        $user = auth()->user();
        $activity = MonevActivity::findOrFail($id);
        abort_unless($user->role === 'admin' || $activity->user_id === $user->id, 403);
        $photos = DB::transaction(function () use ($id, $user, $activity) {
            User::whereKey($activity->user_id)->lockForUpdate()->firstOrFail();
            $current = MonevActivity::findOrFail($id);
            if ($user->role !== 'admin') {
                $attendance = Attendance::where('user_id', $current->user_id)->where('date', $current->date->toDateString())->first();
                $this->ensureMonevIsOpen($attendance, Carbon::now(WorkCalendar::TIMEZONE));
            }
            $current->delete();
            return $current->photos ?? [];
        });
        Storage::disk('employee-files')->delete($photos);
        Log::notice('monev.deleted', ['actor_id' => $user->id, 'activity_id' => (int) $id]);

        notify()->success('Entri kegiatan berhasil dihapus.', 'Berhasil');
        return redirect()->back();
    }

    /**
     * Detail Modal Monev
     */
    public function getMonevDetail($id)
    {
        $viewer = auth()->user();
        $attendance = OutsourcingHistory::records(Attendance::with(['user.employee.role']), $viewer)->findOrFail($id);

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
    // AKHIR Simpan, hapus, dan tampilkan Monev

    // AWAL Koordinat dan berkas presensi
    // Simpan foto pada disk privat employee-files.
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
     * Dekode foto Base64 dan simpan ke disk privat.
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
    // AKHIR Koordinat dan berkas presensi
}
