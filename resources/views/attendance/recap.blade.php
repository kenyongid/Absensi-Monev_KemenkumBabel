{{-- AWAL Halaman rekap gabungan presensi dan Monev --}}
<x-layouts.layout :title="$title" :active="$active">
    <div class="max-w-7xl mx-auto">
        @include('attendance.recap.header')
        @if(auth()->user()->canSubmitAttendance())
            @include('attendance.recap.request-card')
        @endif
        @if($errors->hasAny(['review_status', 'review_note']))
            <p role="alert" class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first('review_status') ?: $errors->first('review_note') }}</p>
        @endif
        @if(in_array(auth()->user()->role, ['admin', 'supervisor'], true))
            <p class="mb-4 text-sm text-gray-600">Foto dan lokasi adalah bukti dari perangkat pegawai. Gunakan Tinjau presensi pada kolom Status jika catatan perlu diperiksa.</p>
        @endif

        @include('attendance.recap.summary')
        <p class="mb-4 text-sm text-gray-600">{{ count($daysOff) }} hari libur kerja dalam periode ini, termasuk akhir pekan dan hari libur terdaftar.</p>

        {{-- AWAL Filter dan tabel rekap --}}
        @include('attendance.recap.filters')
        @include('attendance.recap.attendance-table')
        {{-- AKHIR Filter dan tabel rekap --}}
    </div>

    @include('attendance.recap.modals')

    <script src="{{ asset('js/attendance-recap.js') }}?v={{ filemtime(public_path('js/attendance-recap.js')) }}" defer></script>
</x-layouts.layout>
{{-- AKHIR Halaman rekap gabungan presensi dan Monev --}}
