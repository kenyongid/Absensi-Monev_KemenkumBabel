<x-layouts.layout :title="$title" :active="$active">
    <div class="max-w-7xl mx-auto">
        @include('attendance.recap.header')

        @include('attendance.recap.summary')
        <p class="mb-4 text-sm text-gray-600">{{ count($daysOff) }} hari libur kerja dalam periode ini, termasuk akhir pekan dan hari libur terdaftar.</p>

        @include('attendance.recap.filters')

        @include('attendance.recap.attendance-table')
    </div>

    @include('attendance.recap.modals')

    <script src="{{ asset('js/attendance-recap.js') }}?v={{ filemtime(public_path('js/attendance-recap.js')) }}" defer></script>
</x-layouts.layout>
