<?php

namespace App\Http\Controllers;

use App\Models\Administration;
use App\Models\Attendance;
use App\Models\User;
use App\Notifications\LeaveSubmitted;
use App\Support\WorkCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AdministrationController extends Controller
{
    private const ANNUAL_LEAVE_LIMIT = 24;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:user')->only(['create', 'store', 'edit', 'update']);
    }

    public static function getCategories(): array
    {
        return [
            'cuti_tahunan' => 'Cuti Tahunan Non-ASN',
            'cuti_sakit' => 'Izin Sakit (Surat Dokter)',
            'izin_pribadi' => 'Izin Kepentingan Pribadi',
            'izin_dinas_luar' => 'Izin Tugas / Dinas Luar',
            'cuti_melahirkan' => 'Cuti Melahirkan',
            'cuti_keguguran' => 'Cuti Bersalin / Keguguran',
            'cuti_berduka' => 'Cuti Berduka / Kematian',
            'cuti_hari_raya' => 'Cuti Bersama / Hari Raya',
            'cuti_alasan_penting' => 'Cuti Karena Alasan Penting',
        ];
    }

    // AWAL Daftar, notifikasi, dan form izin
    // Pegawai membuka pengajuan miliknya. Pemantau hanya melihat data dalam cakupannya.
    /**
     * Endpoint API untuk mengecek jumlah pengajuan cuti yang masih pending
     */
    public function getPendingCount()
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'supervisor'], true), 403);

        $pending = Administration::with(['user.employee.role'])
            ->where('status', 'pending')
            ->latest()
            ->get(['id', 'user_id', 'leave_category', 'start_date', 'lama_hari_cuti']);

        $latest = $pending->first();
        $categories = self::getCategories();

        return response()->json([
            'count' => $pending->count(),
            'latest_name' => $latest?->user?->name ?? null,
            'latest_category' => $latest ? ($categories[$latest->leave_category] ?? $latest->leave_category) : null,
            'latest_date' => $latest ? Carbon::parse($latest->start_date)->translatedFormat('d M Y') : null,
            'items' => $pending->map(function ($item) use ($categories) {
                return [
                    'id' => $item->id,
                    'user_name' => $item->user?->name ?? 'User',
                    'role_name' => $item->user?->employee?->role?->name ?? 'Non-ASN',
                    'category' => $categories[$item->leave_category] ?? $item->leave_category,
                    'start_date' => Carbon::parse($item->start_date)->translatedFormat('d M Y'),
                    'duration' => $item->lama_hari_cuti . ' hari',
                ];
            }),
        ]);
    }

    public function create()
    {
        $user = auth()->user();

        if (Administration::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            return redirect()->route('administration.index');
        }

        $pastLeaves = Administration::with(['approver'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('administration.create', [
            'title' => 'Pengajuan Izin & Cuti Non-ASN',
            'active' => 'administration',
            'categories' => self::getCategories(),
            'pastLeaves' => $pastLeaves,
            'annualLeaveBalance' => $this->currentAnnualLeaveBalance($user),
        ]);
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $today = Carbon::today()->toDateString();

        // ALUR PEGAWAI NON-ASN: Langsung Form Pengajuan atau Halaman Tunggu Persetujuan
        if ($user->canSubmitAttendance()) {
            $pendingLeave = Administration::with(['approver'])
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->latest()
                ->first();

            if ($pendingLeave) {
                // Tampilkan Halaman Tunggu
                $pastLeaves = Administration::with(['approver'])
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $pendingLeave->id)
                    ->latest()
                    ->take(10)
                    ->get();

                return view('administration.waiting', [
                    'title' => 'Halaman Tunggu - Pengajuan Izin Non-ASN',
                    'active' => 'administration',
                    'pendingLeave' => $pendingLeave,
                    'categories' => self::getCategories(),
                    'pastLeaves' => $pastLeaves,
                    'annualLeaveBalance' => $this->currentAnnualLeaveBalance($user),
                ]);
            }

            // Jika tidak ada yang pending, tampilkan langsung Form Pengajuan Izin
            $pastLeaves = Administration::with(['approver'])
                ->where('user_id', $user->id)
                ->latest()
                ->take(10)
                ->get();

            return view('administration.create', [
                'title' => 'Pengajuan Izin & Cuti Non-ASN',
                'active' => 'administration',
                'categories' => self::getCategories(),
                'pastLeaves' => $pastLeaves,
                'annualLeaveBalance' => $this->currentAnnualLeaveBalance($user),
            ]);
        }

        // Dashboard Pengajuan Izin, Cuti & Surat Sakit Pegawai
        $baseStatsQuery = \App\Support\OutsourcingHistory::records(Administration::query(), $user, 'start_date', 'end_date');
        $query = (clone $baseStatsQuery)->with(['user.employee.role', 'approver']);

        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->whereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%' . $search . '%'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter berdasarkan kategori izin/cuti
        if ($user->role !== 'outsourcing' && $request->filled('leave_category')) {
            $query->where('leave_category', $request->leave_category);
        }

        // Filter berdasarkan status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $administrations = $query->latest()->paginate(10);

        // Hitung statistik untuk Dashboard Izin
        $stats = [
            'total' => (clone $baseStatsQuery)->count(),
            'pending' => (clone $baseStatsQuery)->where('status', 'pending')->count(),
            'approved' => (clone $baseStatsQuery)->where('status', 'approved')->count(),
            'rejected' => (clone $baseStatsQuery)->where('status', 'rejected')->count(),
            'sakit' => (clone $baseStatsQuery)->where('leave_category', 'cuti_sakit')->count(),
            'cuti' => (clone $baseStatsQuery)->where('leave_category', 'cuti_tahunan')->count(),
            'izin' => (clone $baseStatsQuery)->whereIn('leave_category', ['izin_pribadi', 'izin_dinas_luar', 'cuti_alasan_penting'])->count(),
        ];

        // Daftar pegawai yang sedang izin/sakit hari ini (status approved)
        $activeLeavesToday = (clone $baseStatsQuery)->with(['user.employee.role'])
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->get();

        return view('administration.index', [
            'administrations' => $administrations,
            'title' => 'Dashboard Pengajuan Izin & Cuti Non-ASN',
            'active' => 'administration',
            'categories' => self::getCategories(),
            'stats' => $stats,
            'activeLeavesToday' => $activeLeavesToday,
            'todayFormatted' => Carbon::now()->locale('id')->translatedFormat('l, d F Y'),
        ]);
    }
    // AKHIR Daftar, notifikasi, dan form izin

    // AWAL Pengajuan izin baru dan notifikasi
    // Kunci akun sebelum memeriksa kuota. Kirim notifikasi setelah data tersimpan.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'leave_category' => ['required', \Illuminate\Validation\Rule::in(array_keys(self::getCategories()))],
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'description' => 'required|string|min:10',
            'bring_laptop' => 'nullable|boolean',
            'contacted' => 'nullable|boolean',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072',
        ], [
            'description.required' => 'Keterangan alasan izin/cuti wajib diisi.',
            'description.min' => 'Keterangan minimal 10 karakter.',
            'attachment.max' => 'Ukuran berkas lampiran maksimal 3MB.',
        ]);

        $attachmentPath = null;
        try {
            DB::beginTransaction();
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $dates = $this->leaveWorkDates($validated['start_date'], $validated['end_date'], $user);
            $this->validateAnnualLeaveQuota($user, $validated['leave_category'], $dates);

            if ($request->hasFile('attachment')) {
                $attachmentPath = $request->file('attachment')->store('leave_attachments', 'employee-files');
                if ($attachmentPath === false) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'attachment' => 'Lampiran gagal disimpan. Silakan unggah ulang dan coba lagi.',
                    ]);
                }
            }

            $administration = new Administration();
            $administration->fill([
                'user_id' => auth()->id(),
                'leave_category' => $validated['leave_category'],
                'lama_hari_cuti' => count($dates),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'description' => $validated['description'],
                'bring_laptop' => $request->boolean('bring_laptop'),
                'contacted' => $request->boolean('contacted'),
                'status' => 'pending',
                'attachment' => $attachmentPath,
            ]);
            $administration->save();

            DB::commit();
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            if ($attachmentPath) {
                Storage::disk('employee-files')->delete($attachmentPath);
            }
            Log::error('Error saving leave submission: ' . $e->getMessage());

            notify()->error('Pengajuan izin gagal disimpan.', 'Error');
            return redirect()->back()->withInput();
        }

        $name = $request->user()->name;
        $period = Carbon::parse($validated['start_date'])->format('d/m/Y') . ' – ' . Carbon::parse($validated['end_date'])->format('d/m/Y');
        $this->notifyLeaveReviewers($administration->id, $administration->user_id, $name, $period);
        notify()->success('Pengajuan izin berhasil diajukan, menunggu persetujuan atasan.', 'Berhasil');
        return redirect()->route('administration.index');
    }

    private function notifyLeaveReviewers(int $leaveId, int $applicantId, string $name, string $period): void
    {
        try {
            $reviewers = User::whereIn('role', ['admin', 'supervisor'])->whereNull('disabled_at')
                ->whereKeyNot($applicantId)->get(['id', 'email']);

            foreach ($reviewers as $reviewer) {
                try {
                    $reviewer->notify(new LeaveSubmitted($name, $period));
                } catch (\Throwable $exception) {
                    Log::warning('leave.notification_failed', [
                        'leave_id' => $leaveId, 'reviewer_id' => $reviewer->id, 'exception' => $exception::class,
                    ]);
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('leave.notification_failed', ['leave_id' => $leaveId, 'exception' => $exception::class]);
        }
    }
    // AKHIR Pengajuan izin baru dan notifikasi

    // AWAL Edit pengajuan milik pegawai
    // Pengajuan harus masih menunggu. Lampiran lama dipertahankan sampai perubahan tersimpan.
    public function edit($id)
    {
        $administration = Administration::findOrFail($id);

        abort_unless($administration->user_id === auth()->id(), 403);
        abort_unless($administration->status === 'pending', 409);

        return view('administration.edit', [
            'administration' => $administration,
            'title' => 'Edit Pengajuan Izin',
            'active' => 'administration',
            'categories' => self::getCategories(),
            'annualLeaveBalance' => $this->currentAnnualLeaveBalance(auth()->user()),
        ]);
    }

    public function update(Request $request, $id)
    {
        $administration = Administration::findOrFail($id);

        abort_unless($administration->user_id === auth()->id(), 403);
        abort_unless($administration->status === 'pending', 409);

        $validated = $request->validate([
            'leave_category' => ['required', \Illuminate\Validation\Rule::in(array_keys(self::getCategories()))],
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'description' => 'required|string|min:10',
            'bring_laptop' => 'nullable|boolean',
            'contacted' => 'nullable|boolean',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072',
        ]);

        try {
            $newAttachment = null;
            $oldAttachment = DB::transaction(function () use ($administration, $request, $validated, &$newAttachment) {
                $leave = $this->lockLeave($administration);
                abort_unless($leave->status === 'pending', 409);
                $dates = $this->leaveWorkDates($validated['start_date'], $validated['end_date'], $leave->user);
                $this->validateAnnualLeaveQuota($leave->user, $validated['leave_category'], $dates, $leave->id);
                $oldAttachment = $leave->attachment;
                if ($request->hasFile('attachment')) {
                    $newAttachment = $request->file('attachment')->store('leave_attachments', 'employee-files');
                    if (!$newAttachment) {
                        throw new \RuntimeException('Could not store leave attachment');
                    }
                    $leave->attachment = $newAttachment;
                }
                $leave->update([
                    ...$validated,
                    'attachment' => $leave->attachment,
                    'lama_hari_cuti' => count($dates),
                    'bring_laptop' => $request->boolean('bring_laptop'),
                    'contacted' => $request->boolean('contacted'),
                ]);
                return $oldAttachment;
            });
            if ($newAttachment && $oldAttachment) {
                Storage::disk('employee-files')->delete($oldAttachment);
            }
            notify()->success('Pengajuan izin berhasil diperbarui.', 'Berhasil');
            return redirect()->route('administration.index');
        } catch (\Illuminate\Validation\ValidationException|\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            if ($newAttachment) {
                Storage::disk('employee-files')->delete($newAttachment);
            }
            throw $e;
        } catch (\Exception $e) {
            if ($newAttachment) {
                Storage::disk('employee-files')->delete($newAttachment);
            }
            Log::error('Error updating leave submission: ' . $e->getMessage());

            notify()->error('Pengajuan izin gagal diperbarui.', 'Error');
            return redirect()->back()->withInput();
        }
    }
    // AKHIR Edit pengajuan milik pegawai

    // AWAL Persetujuan izin dan sinkronisasi presensi
    // Cek kuota serta benturan izin atau presensi sebelum menyetujui.
    public function approve(Request $request, $id)
    {
        if (!in_array(auth()->user()->role, ['admin', 'supervisor'])) {
            abort(403, 'Hanya admin / atasan yang dapat menyetujui izin.');
        }

        DB::transaction(function () use ($request, $id) {
            $administration = $this->lockLeave(Administration::findOrFail($id));
            abort_unless($administration->status === 'pending', 409);
            $dates = $this->leaveWorkDates($administration->start_date, $administration->end_date, $administration->user);
            $this->validateAnnualLeaveQuota($administration->user, $administration->leave_category, $dates, $administration->id);
            if (Attendance::where('user_id', $administration->user_id)->whereIn('date', $dates)->whereNotNull('check_in_time')->lockForUpdate()->first(['id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['start_date' => 'Periode ini sudah memiliki presensi masuk. Koreksi tanggal pengajuan sebelum menyetujui.']);
            }
            if (Administration::where('user_id', $administration->user_id)->where('status', 'approved')
                ->where('start_date', '<=', $administration->end_date)->where('end_date', '>=', $administration->start_date)
                ->lockForUpdate()->first(['id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['start_date' => 'Periode ini bertumpang tindih dengan izin yang sudah disetujui.']);
            }
            $administration->update([
                'status' => 'approved',
                'lama_hari_cuti' => count($dates),
                'approver_id' => auth()->id(),
                'approver_note' => $request->input('approver_note', 'Disetujui oleh atasan.'),
            ]);

            foreach ($dates as $date) {

                Attendance::updateOrCreate(
                    [
                        'user_id' => $administration->user_id,
                        'date' => $date,
                    ],
                    $this->attendanceLeaveAttributes($administration),
                );
            }
        });

        Log::notice('leave.approved', ['leave_id' => (int) $id, 'actor_id' => auth()->id()]);
        notify()->success('Pengajuan izin berhasil disetujui.', 'Disetujui');
        return redirect()->back();
    }
    // AKHIR Persetujuan izin dan sinkronisasi presensi

    // Call inside a transaction after locking the employee's user row.
    // AWAL Kuota cuti tahunan dan perhitungan hari kerja
    // Validasi perubahan berjalan dalam transaksi dengan kunci akun. Tampilan saldo memakai perhitungan yang sama.
    private function validateAnnualLeaveQuota(User $user, string $category, array $dates, ?int $ignoredId = null): void
    {
        if ($category !== 'cuti_tahunan') {
            return;
        }

        $requestedDaysByYear = array_count_values(array_map(fn ($date) => substr($date, 0, 4), $dates));
        foreach ($requestedDaysByYear as $year => $requestedDays) {
            $remainingDays = $this->remainingAnnualLeave($user, $year, $ignoredId, lock: true);
            if ($requestedDays > $remainingDays) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'end_date' => "Sisa kuota cuti tahunan {$year} adalah {$remainingDays} hari kerja. Pengajuan ini membutuhkan {$requestedDays} hari kerja pada tahun tersebut.",
                ]);
            }
        }
    }

    private function currentAnnualLeaveBalance(User $user): array
    {
        $year = Carbon::now(WorkCalendar::TIMEZONE)->year;

        return [
            'year' => $year,
            'limit' => self::ANNUAL_LEAVE_LIMIT,
            'remaining' => $this->remainingAnnualLeave($user, $year),
        ];
    }

    private function remainingAnnualLeave(User $user, int $year, ?int $ignoredId = null, bool $lock = false): int
    {
        $yearStart = "{$year}-01-01";
        $yearEnd = "{$year}-12-31";
        $leaves = Administration::where('user_id', $user->id)
            ->where('leave_category', 'cuti_tahunan')
            ->whereIn('status', ['pending', 'approved'])
            ->where('start_date', '<=', $yearEnd)
            ->where('end_date', '>=', $yearStart)
            ->when($ignoredId !== null, fn ($query) => $query->whereKeyNot($ignoredId))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['start_date', 'end_date']);

        if ($leaves->isEmpty()) {
            return self::ANNUAL_LEAVE_LIMIT;
        }

        $holidays = WorkCalendar::holidays(Carbon::parse($yearStart), Carbon::parse($yearEnd));
        $security = $user->employee?->role?->name === 'Satpam';
        $usedDays = 0;
        foreach ($leaves as $leave) {
            $start = Carbon::parse(max($yearStart, $leave->start_date), WorkCalendar::TIMEZONE);
            $end = Carbon::parse(min($yearEnd, $leave->end_date), WorkCalendar::TIMEZONE);
            $usedDays += count($this->scheduledWorkDates($start, $end, $holidays, $security));
        }

        return max(0, self::ANNUAL_LEAVE_LIMIT - $usedDays);
    }

    private function leaveWorkDates(string $from, string $to, User $user): array
    {
        $start = Carbon::parse($from, WorkCalendar::TIMEZONE);
        $end = Carbon::parse($to, WorkCalendar::TIMEZONE);
        if ($end->lt($start) || $start->diffInDays($end) >= 366) {
            throw \Illuminate\Validation\ValidationException::withMessages(['end_date' => 'Periode izin atau cuti maksimal 366 hari kalender.']);
        }
        $holidays = WorkCalendar::holidays($start, $end);
        $security = $user->employee?->role?->name === 'Satpam';
        $dates = $this->scheduledWorkDates($start, $end, $holidays, $security);
        if (!$dates) {
            throw \Illuminate\Validation\ValidationException::withMessages(['end_date' => 'Periode yang dipilih tidak berisi hari kerja.']);
        }
        return $dates;
    }

    private function scheduledWorkDates(Carbon $start, Carbon $end, \Illuminate\Support\Collection $holidays, bool $security): array
    {
        $dates = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            if (WorkCalendar::worksOn($day, $holidays, $security)) {
                $dates[] = $day->toDateString();
            }
        }
        return $dates;
    }
    // AKHIR Kuota cuti tahunan dan perhitungan hari kerja

    // AWAL Penolakan, penghapusan, dan pemulihan presensi
    // Admin dan Kabag hanya menghapus setelah keputusan. Pemohon bisa membatalkan pengajuan miliknya yang masih menunggu.
    public function reject(Request $request, $id)
    {
        if (!in_array(auth()->user()->role, ['admin', 'supervisor'])) {
            abort(403, 'Hanya admin / atasan yang dapat menolak izin.');
        }

        $request->validate([
            'approver_note' => 'required|string|max:255',
        ], [
            'approver_note.required' => 'Harap berikan alasan penolakan.',
        ]);

        DB::transaction(function () use ($request, $id) {
            $leave = $this->lockLeave(Administration::findOrFail($id));
            abort_unless($leave->status === 'pending', 409);
            $leave->update([
                'status' => 'rejected',
                'approver_id' => auth()->id(),
                'approver_note' => $request->input('approver_note'),
            ]);
        });

        Log::notice('leave.rejected', ['leave_id' => (int) $id, 'actor_id' => auth()->id()]);
        notify()->success('Pengajuan izin telah ditolak.', 'Ditolak');
        return redirect()->back();
    }

    public function destroy($id)
    {
        $user = auth()->user();
        $canReview = in_array($user->role, ['admin', 'supervisor'], true);
        $attachment = DB::transaction(function () use ($id, $user, $canReview) {
            $leave = Administration::findOrFail($id);
            abort_unless($canReview || ($user->role === 'user' && $leave->user_id === $user->id), 403);

            $leave = $this->lockLeave($leave);
            abort_unless($canReview || $leave->status === 'pending', 403);
            abort_if($canReview && $leave->status === 'pending', 409, 'Setujui atau tolak pengajuan sebelum menghapusnya.');

            if ($leave->status === 'approved') {
                $this->restoreAttendanceAfterLeaveRemoval($leave);
            }

            $leave->delete();

            return $leave->attachment;
        });

        if ($attachment) {
            Storage::disk('employee-files')->delete($attachment);
        }

        Log::notice('leave.deleted', ['leave_id' => (int) $id, 'actor_id' => $user->id]);
        notify()->success('Pengajuan izin berhasil dihapus.', 'Berhasil');
        return redirect()->route('administration.index');
    }

    private function lockLeave(Administration $leave): Administration
    {
        // Serialize leave changes for the employee, including overlapping requests.
        $leave->user()->lockForUpdate()->firstOrFail();

        return Administration::lockForUpdate()->findOrFail($leave->id);
    }

    private function attendanceLeaveAttributes(Administration $leave): array
    {
        return [
            'status' => $leave->leave_category === 'cuti_sakit' ? 'sakit' : 'izin',
            'notes' => 'Izin/Cuti: ' . (self::getCategories()[$leave->leave_category] ?? $leave->leave_category),
        ];
    }

    private function restoreAttendanceAfterLeaveRemoval(Administration $leave): void
    {
        $attributes = $this->attendanceLeaveAttributes($leave);
        $attendances = Attendance::where('user_id', $leave->user_id)
            ->whereBetween('date', [$leave->start_date, $leave->end_date])
            ->where($attributes)
            ->lockForUpdate()
            ->get();

        $otherLeaves = Administration::where('user_id', $leave->user_id)
            ->whereKeyNot($leave->id)
            ->where('status', 'approved')
            ->where('start_date', '<=', $leave->end_date)
            ->where('end_date', '>=', $leave->start_date)
            ->latest('updated_at')->orderByDesc('id')
            ->lockForUpdate()
            ->get();

        foreach ($attendances as $attendance) {
            $date = $attendance->date->toDateString();
            $activeLeave = $otherLeaves->first(fn (Administration $other) => $other->start_date <= $date && $other->end_date >= $date);
            if ($activeLeave) {
                $attendance->update($this->attendanceLeaveAttributes($activeLeave));
            } else {
                $attendance->update([
                    'status' => $attendance->check_in_time
                        ? ($attendance->check_in_status === 'terlambat' ? 'terlambat' : 'hadir')
                        : 'alpha',
                    'notes' => null,
                ]);
            }
        }
    }
    // AKHIR Penolakan, penghapusan, dan pemulihan presensi

    // AWAL Cetak surat keterangan izin atau cuti
    // Batasi dokumen pada pengajuan yang disetujui dan pihak yang berhak melihatnya.
    /**
     * Cetak Bukti Cuti / Izin Resmi dengan Tanda Tangan QR Code
     */
    public function printLeave($id)
    {
        $administration = Administration::with(['user.employee.role', 'approver'])->findOrFail($id);
        $user = auth()->user();

        if ($user->role === 'outsourcing' || (!$user->canMonitorAttendance() && $administration->user_id !== $user->id)) {
            abort(403, 'Anda tidak berhak mencetak dokumen perizinan ini.');
        }
        abort_unless($administration->status === 'approved', 409);

        $office = \App\Models\OfficeSetting::getActive();
        $categories = self::getCategories();

        // Generate data string untuk verifikasi QR Code
        $docNumber = 'CUTI/' . Carbon::parse($administration->created_at)->format('Y/m') . '/' . str_pad($administration->id, 4, '0', STR_PAD_LEFT);
        return \App\Support\ReportVerification::render('administration.print', [
            'title' => 'Surat Bukti Persetujuan Cuti - ' . ($administration->user?->name ?? 'Pegawai'),
            'administration' => $administration,
            'office' => $office,
            'categories' => $categories,
            'docNumber' => $docNumber,
        ], 'leave', 125);
    }
    // AKHIR Cetak surat keterangan izin atau cuti
}
