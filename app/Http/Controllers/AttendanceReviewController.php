<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AttendanceReviewController extends Controller
{
    // AWAL Catat tinjauan presensi
    // Aksi untuk Admin dan Supervisor. Tinjauan terpisah dari status kehadiran.
    public function update(Request $request, Attendance $attendance)
    {
        abort_unless($attendance->check_in_time, 404);
        $review = $request->validate([
            'review_status' => 'required|in:needs_review,reviewed',
            'review_note' => 'required|string|max:500',
        ]);

        $attendance->forceFill($review)->save();
        Log::notice('attendance.review_recorded', [
            'actor_id' => $request->user()->id,
            'attendance_id' => $attendance->id,
            'status' => $review['review_status'],
        ]);

        return back()->with('success', 'Peninjauan presensi tersimpan.');
    }
    // AKHIR Catat tinjauan presensi
}
