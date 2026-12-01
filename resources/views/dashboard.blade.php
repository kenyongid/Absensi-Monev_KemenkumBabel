<x-layouts.layout :title="$title" :active="$active">
    <div class="max-w-7xl mx-auto py-6 px-4">
        @include('dashboard.header')
        @if($dayOffLabel)
            <p class="mb-4 rounded-xl bg-blue-50 p-4 font-semibold text-blue-800">Libur kerja · {{ $dayOffLabel }}</p>
        @endif
        @include('dashboard.tab-navigation')

        @include('dashboard.all-employees')

        @include('dashboard.late')

        @include('dashboard.present')

        @include('dashboard.absent')

        @include('dashboard.sick')

        @include('dashboard.leave')

        @include('dashboard.monev')
    </div>

    @include('dashboard.activity-modal')

    @include('dashboard.photo-modal')

    <script src="{{ asset('js/dashboard.js') }}" defer></script>
</x-layouts.layout>
