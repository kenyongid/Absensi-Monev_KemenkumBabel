<?php

namespace App\Http\Controllers;

use App\Models\OfficeSetting;
use App\Support\WorkCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // AWAL Lokasi dan jadwal reguler
    // Urutkan jam buka masuk, batas tepat waktu, dan jam buka pulang.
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

        // Normalize HTML time fields and existing TIME values before comparing.
        foreach (['check_in_start', 'check_in_end', 'check_out_start'] as $field) {
            $validated[$field] = str_pad($validated[$field], 8, ':00');
        }
        if ($validated['check_in_end'] < $validated['check_in_start']) {
            throw ValidationException::withMessages([
                'check_in_end' => 'Batas tepat waktu harus sama dengan atau setelah jam buka absen masuk.',
            ]);
        }
        if ($validated['check_out_start'] < $validated['check_in_end']) {
            throw ValidationException::withMessages([
                'check_out_start' => 'Jam buka absen pulang harus sama dengan atau setelah batas tepat waktu.',
            ]);
        }
        if ($validated['check_in_end'] >= WorkCalendar::FRIDAY_MONEV_END . ':00') {
            throw ValidationException::withMessages([
                'check_in_end' => 'Batas tepat waktu harus sebelum penutupan Monev Jumat pukul ' . WorkCalendar::FRIDAY_MONEV_END . ' WIB.',
            ]);
        }
        if ($validated['check_out_start'] < WorkCalendar::REGULAR_MONEV_END . ':00') {
            throw ValidationException::withMessages([
                'check_out_start' => 'Jam buka absen pulang Senin–Kamis paling awal pukul ' . WorkCalendar::REGULAR_MONEV_END . ' WIB.',
            ]);
        }

        $office = OfficeSetting::getActive();
        $office->update($validated);

        notify()->success('Titik lokasi kantor dan ketentuan presensi berhasil diperbarui.', 'Berhasil');
        return redirect()->route('attendance.settings');
    }
    // AKHIR Lokasi dan jadwal reguler

    // AWAL Pengaturan hari libur
    // Hari libur memengaruhi jadwal kerja dan cuti.
    public function saveHoliday(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9998-12-31',
            'name' => 'required|string|max:255',
            'original_holiday_date' => 'nullable|date_format:Y-m-d',
        ]);

        $holiday = ['date' => $validated['date'], 'name' => $validated['name']];
        $originalDate = $validated['original_holiday_date'] ?? null;
        if ($originalDate !== null) {
            try {
                DB::transaction(function () use ($originalDate, $holiday) {
                    $original = DB::table('attendance_holidays')->where('date', $originalDate);
                    abort_unless($original->lockForUpdate()->first(), 404);
                    $original->update($holiday);
                });
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'date' => 'Sudah ada hari libur pada tanggal tersebut.',
                ]);
            }
        } else {
            DB::table('attendance_holidays')->upsert([$holiday], ['date'], ['name']);
        }

        return redirect()->to(route('attendance.index', ['calendar_month' => substr($holiday['date'], 0, 7)]) . '#kelola-hari-libur', 303)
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
    // AKHIR Pengaturan hari libur

    // AWAL Pengaturan hari peringatan
    // Peringatan hanya memberi informasi di kalender.
    public function saveCommemoration(Request $request)
    {
        $data = $request->validateWithBag('commemoration', [
            'commemoration_date' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9998-12-31',
            'commemoration_name' => 'required|string|max:150',
            'repeats_yearly' => 'sometimes|boolean',
            'commemoration_id' => 'nullable|integer|min:1',
            'calendar_month' => 'nullable|date_format:Y-m',
        ]);
        $event = [
            'date' => $data['commemoration_date'],
            'name' => $data['commemoration_name'],
            'repeats_yearly' => $request->boolean('repeats_yearly'),
        ];
        $month = substr($event['date'], 0, 7);
        if (isset($data['commemoration_id'])) {
            try {
                $originalDate = DB::transaction(function () use ($data, $event) {
                    $record = DB::table('attendance_commemorations')->where('id', $data['commemoration_id']);
                    $original = $record->lockForUpdate()->first();
                    abort_unless($original, 404);
                    $record->update($event);

                    return $original->date;
                });
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'commemoration_name' => 'Hari peringatan dengan tanggal, nama, dan pilihan pengulangan tersebut sudah ada.',
                ])->errorBag('commemoration');
            }
            if ($originalDate === $event['date']) {
                $month = $data['calendar_month'] ?? $month;
            }
        } else {
            DB::table('attendance_commemorations')->insertOrIgnore($event);
        }

        return redirect()->to(route('attendance.index', ['calendar_month' => $month]) . '#atur-hari-peringatan', 303)
            ->with('commemoration_message', 'Hari peringatan tersimpan.');
    }

    public function deleteCommemoration(Request $request, int $id)
    {
        $month = $request->validate(['calendar_month' => 'nullable|date_format:Y-m'])['calendar_month'] ?? null;
        abort_unless(DB::table('attendance_commemorations')->where('id', $id)->delete(), 404);

        return redirect()->route('attendance.index', ['calendar_month' => $month], 303)
            ->with('commemoration_message', 'Hari peringatan dihapus dari kalender.');
    }
    // AKHIR Pengaturan hari peringatan

    // AWAL Agenda dan catatan Kanwil
    // Satu agenda per tanggal. Rute perubahan dibatasi untuk Admin.
    public function saveAgenda(Request $request)
    {
        $data = $request->validateWithBag('agenda', [
            'agenda_date' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9998-12-31',
            'agenda_title' => 'required|string|max:150',
            'agenda_note' => 'required|string|max:2000',
        ]);
        DB::table('attendance_agendas')->upsert([[
            'date' => $data['agenda_date'],
            'title' => $data['agenda_title'],
            'note' => $data['agenda_note'],
        ]], ['date'], ['title', 'note']);

        return redirect()->to(route('attendance.index', ['calendar_month' => substr($data['agenda_date'], 0, 7)]) . '#kalender', 303)
            ->with('agenda_message', 'Agenda Kanwil tersimpan.');
    }

    public function deleteAgenda(string $date)
    {
        abort_unless(DB::table('attendance_agendas')->where('date', $date)->delete(), 404);

        return redirect()->to(route('attendance.index', ['calendar_month' => substr($date, 0, 7)]) . '#kalender', 303)
            ->with('agenda_message', 'Agenda Kanwil dihapus.');
    }
    // AKHIR Agenda dan catatan Kanwil

    // AWAL Kalibrasi koordinat kantor
    // Simpan titik yang diajukan Admin.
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
    // AKHIR Kalibrasi koordinat kantor
}
