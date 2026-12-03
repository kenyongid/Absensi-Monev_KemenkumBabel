<?php

namespace App\Http\Controllers;

use App\Models\OfficeSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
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
}
