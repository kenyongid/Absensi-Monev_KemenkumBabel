<?php

namespace App\Http\Controllers;

use App\Models\Administration;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use DateTime;
use Carbon\Carbon;

class AdministrationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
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

        // Jika bukan admin/supervisor dan masih punya pengajuan pending, arahkan ke Halaman Tunggu
        if (!in_array($user->role, ['admin', 'supervisor'])) {
            $pendingLeave = Administration::with(['approver'])
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->latest()
                ->first();

            if ($pendingLeave) {
                notify()->info('Anda masih memiliki permohonan izin yang sedang menunggu persetujuan atasan.', 'Halaman Tunggu');
                return redirect()->route('administration.index');
            }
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
        ]);
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $today = Carbon::today()->toDateString();

        // ALUR PEGAWAI NON-ASN: Langsung Form Pengajuan atau Halaman Tunggu Persetujuan
        if (!$user->canMonitorAttendance()) {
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
            ]);
        }

        // Dashboard Pengajuan Izin, Cuti & Surat Sakit Pegawai
        $baseStatsQuery = Administration::query()
            ->when($user->role === 'outsourcing', fn ($query) => $query->whereIn('user_id', User::visibleTo($user)->select('id')));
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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'leave_category' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'description' => 'required|string|min:10',
            'bring_laptop' => 'nullable|boolean',
            'contacted' => 'nullable|boolean',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072',
        ], [
            'description.required' => 'Keterangan alasan izin/cuti wajib diisi.',
            'description.min' => 'Keterangan minimal 10 karakter.',
            'attachment.max' => 'Ukuran berkas lampiran maksimal 3MB.',
        ]);

        try {
            DB::beginTransaction();

            $startDate = new DateTime($validated['start_date']);
            $endDate = new DateTime($validated['end_date']);
            $lamaCuti = $startDate->diff($endDate)->days + 1;

            $attachmentPath = null;
            if ($request->hasFile('attachment')) {
                $attachmentPath = $request->file('attachment')->store('leave_attachments', 'employee-files');
            }

            $administration = new Administration();
            $administration->fill([
                'user_id' => auth()->id(),
                'leave_category' => $validated['leave_category'],
                'lama_hari_cuti' => $lamaCuti,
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
            notify()->success('Pengajuan izin berhasil diajukan, menunggu persetujuan atasan.', 'Berhasil');
            return redirect()->route('administration.index');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saving leave submission: ' . $e->getMessage());

            notify()->error('Pengajuan izin gagal disimpan.', 'Error');
            return redirect()->back()->withInput();
        }
    }

    public function edit($id)
    {
        $administration = Administration::findOrFail($id);

        // Hanya pemilik atau admin yang bisa edit jika status pending
        if (auth()->user()->role !== 'admin' && $administration->user_id !== auth()->id()) {
            abort(403);
        }
        abort_unless($administration->status === 'pending', 409);

        return view('administration.edit', [
            'administration' => $administration,
            'title' => 'Edit Pengajuan Izin',
            'active' => 'administration',
            'categories' => self::getCategories(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $administration = Administration::findOrFail($id);

        if (auth()->user()->role !== 'admin' && $administration->user_id !== auth()->id()) {
            abort(403);
        }
        abort_unless($administration->status === 'pending', 409);

        $validated = $request->validate([
            'leave_category' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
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
                $oldAttachment = $leave->attachment;
                if ($request->hasFile('attachment')) {
                    $newAttachment = $request->file('attachment')->store('leave_attachments', 'employee-files');
                    if (!$newAttachment) {
                        throw new \RuntimeException('Could not store leave attachment');
                    }
                    $leave->attachment = $newAttachment;
                }
                $startDate = new DateTime($validated['start_date']);
                $endDate = new DateTime($validated['end_date']);
                $leave->update([
                    ...$validated,
                    'attachment' => $leave->attachment,
                    'lama_hari_cuti' => $startDate->diff($endDate)->days + 1,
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
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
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

    public function approve(Request $request, $id)
    {
        if (!in_array(auth()->user()->role, ['admin', 'supervisor'])) {
            abort(403, 'Hanya admin / atasan yang dapat menyetujui izin.');
        }

        DB::transaction(function () use ($request, $id) {
            $administration = $this->lockLeave(Administration::findOrFail($id));
            abort_unless($administration->status === 'pending', 409);
            $administration->update([
                'status' => 'approved',
                'approver_id' => auth()->id(),
                'approver_note' => $request->input('approver_note', 'Disetujui oleh atasan.'),
            ]);

            $start = Carbon::parse($administration->start_date);
            $end = Carbon::parse($administration->end_date);

            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                if ($date->isWeekend()) continue;

                Attendance::updateOrCreate(
                    [
                        'user_id' => $administration->user_id,
                        'date' => $date->toDateString(),
                    ],
                    $this->attendanceLeaveAttributes($administration),
                );
            }
        });

        Log::notice('leave.approved', ['leave_id' => (int) $id, 'actor_id' => auth()->id()]);
        notify()->success('Pengajuan izin berhasil disetujui.', 'Disetujui');
        return redirect()->back();
    }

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
        return view('administration.print', [
            'title' => 'Surat Bukti Persetujuan Cuti - ' . ($administration->user?->name ?? 'Pegawai'),
            'administration' => $administration,
            'office' => $office,
            'categories' => $categories,
            'docNumber' => $docNumber,
            ...\App\Support\ReportVerification::make('leave', 125),
        ]);
    }
}
