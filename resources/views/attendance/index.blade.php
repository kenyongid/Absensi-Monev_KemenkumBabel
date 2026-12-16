{{-- AWAL Halaman presensi harian dan kalender --}}
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}?v={{ filemtime(public_path('css/attendance.css')) }}">
@endpush

<x-layouts.layout :title="$title" :active="$active">
    <div class="attendance-page max-w-7xl mx-auto">
        @include('attendance.daily.header')

        @include('attendance.daily.agendas')

        @include('attendance.daily.holiday-announcements')

        @include('attendance.daily.commemorations')

        @if($user->canSubmitAttendance())
            @include('attendance.daily.leave-status')
            @include('attendance.daily.reminders')

            @unless($attendanceClosed)
                @include('attendance.daily.office')
            @endunless

            @if($errors->hasAny(['photo', 'latitude', 'longitude', 'shift', 'attendance_id', 'attendance_date', 'check_in_start']))
                <p role="alert" class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">
                    {{ $errors->first('photo') ?: $errors->first('latitude') ?: $errors->first('longitude') ?: $errors->first('shift') ?: $errors->first('attendance_id') ?: $errors->first('attendance_date') ?: $errors->first('check_in_start') }}
                </p>
            @endif

            {{-- AWAL Blok absen masuk dan absen pulang --}}
            <div id="presensi-hari-ini">
                @if($attendanceClosed)
                    <p class="mb-6 rounded-xl bg-neutral-900 p-4 font-semibold text-white">Libur kerja hari ini. Presensi ditutup.</p>
                @elseif($todayApprovedLeave && $monevDate === $todayDate)
                    <p class="mb-6 rounded-xl bg-blue-50 p-4 font-semibold text-blue-800">Izin atau cuti disetujui untuk hari ini. Jika tanggal perlu dikoreksi, hubungi Supervisor.</p>
                @else
                    <div class="attendance-grid grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                        @include('attendance.daily.check-in')
                        @include('attendance.daily.check-out', ['attendance' => $checkoutAttendance])
                    </div>
                @endif
            </div>
            {{-- AKHIR Blok absen masuk dan absen pulang --}}
        @endif

        {{-- AWAL Kalender presensi --}}
        @include('attendance.daily.calendar')
        {{-- AKHIR Kalender presensi --}}

        {{-- AWAL Blok pengisian dan daftar Monev --}}
        <div id="monev-section" class="bg-white border rounded-2xl p-6 shadow-md mb-8">
            @include('attendance.daily.monev-header')

            @include('attendance.daily.monev-form')

            @include('attendance.daily.monev-list')
        </div>
        {{-- AKHIR Blok pengisian dan daftar Monev --}}
    </div>

    @include('attendance.daily.photo-modal')

    @include('attendance.daily.scripts')
</x-layouts.layout>
{{-- AKHIR Halaman presensi harian dan kalender --}}
