<?php

namespace App\Http\Controllers;

use App\Models\RecapRequest;
use App\Models\User;
use App\Support\SupervisorApproval;
use App\Support\WorkCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AttendanceRecapRequestController extends Controller
{
    // AWAL Daftar dan pengajuan rekap bulanan
    // Permintaan aktif unik per pegawai dan periode. Persetujuan ulang mengganti versi QR.
    public function index(Request $request)
    {
        return view('attendance.recap.requests', [
            'queue' => RecapRequest::with('user')->forEmployees()
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->latest('updated_at')->latest('id')->paginate(15),
            'supervisors' => $request->user()->role === 'admin' ? SupervisorApproval::choices() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $period = $request->validate([
            'year' => 'required|integer|between:1900,9998',
            'month' => 'required|integer|between:1,12',
        ]);
        if (sprintf('%04d-%02d', $period['year'], $period['month']) > now(WorkCalendar::TIMEZONE)->format('Y-m')) {
            throw ValidationException::withMessages(['recap' => 'Pilih bulan berjalan atau bulan yang sudah lewat.']);
        }

        $message = DB::transaction(function () use ($request, $period) {
            $employee = User::nonAsn()->lockForUpdate()->findOrFail($request->user()->id);
            $recap = RecapRequest::firstOrNew(['user_id' => $employee->id, ...$period]);
            if ($recap->status === 'pending') {
                return 'Permintaan rekap ini sudah menunggu peninjauan.';
            }
            if ($recap->matchesCurrentRecap($employee)) {
                return 'Rekap untuk periode ini sudah disetujui.';
            }

            $recap->fill([
                'status' => 'pending', 'reviewer_id' => null, 'review_note' => null,
                'signer_id' => null, 'signer_name' => null, 'signer_signature_path' => null,
                'signed_at' => null, 'content_hash' => null,
            ])->save();

            return 'Permintaan cetak rekap dikirim ke Supervisor.';
        });

        return redirect()->route('attendance.recap', $period)->with('recap_message', $message);
    }
    // AKHIR Daftar dan pengajuan rekap bulanan

    // AWAL Keputusan dan penyimpanan versi rekap
    public function review(Request $request, RecapRequest $recapRequest)
    {
        $review = $request->validate([
            'decision' => 'required|in:approve,reject',
            'review_note' => 'nullable|required_if:decision,reject|string|max:255',
        ], ['review_note.required_if' => 'Isi alasan penolakan rekap.']);

        $record = DB::transaction(function () use ($request, $recapRequest, $review) {
            $employee = User::nonAsn()->lockForUpdate()->findOrFail($recapRequest->user_id);
            $record = RecapRequest::lockForUpdate()->findOrFail($recapRequest->id);
            abort_unless($record->status === 'pending', 409, 'Permintaan ini sudah ditinjau.');
            $record->fill([
                'reviewer_id' => $request->user()->id,
                'review_note' => $review['review_note'] ?? null,
                'status' => $review['decision'] === 'approve' ? 'approved' : 'rejected',
            ]);
            if ($record->status === 'approved') {
                $record->fill([
                    ...SupervisorApproval::signerSnapshot($request),
                    'content_hash' => $record->recapFingerprint($employee),
                ]);
            }
            $record->save();

            return $record;
        });

        Log::notice('recap.reviewed', [
            'request_id' => $record->id, 'status' => $record->status,
            'actor_id' => $record->reviewer_id, 'signer_id' => $record->signer_id,
        ]);

        return back()->with('recap_message', $record->status === 'approved' ? 'Cetak rekap disetujui.' : 'Permintaan rekap ditolak.');
    }
    // AKHIR Keputusan dan penyimpanan versi rekap
}
