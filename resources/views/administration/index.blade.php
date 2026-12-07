{{-- AWAL Halaman pemantauan dan peninjauan izin --}}
<x-layouts.layout :title="$title" :active="$active">
    <div class="max-w-7xl mx-auto">
        @include('administration.partials.header')
        @if($errors->any())
            <p role="alert" class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</p>
        @endif

        @include('administration.partials.summary')

        @include('administration.partials.filters')

        @include('administration.partials.leave-table')
    </div>

    @include('administration.partials.modals')

    <script src="{{ asset('js/administration.js') }}?v={{ filemtime(public_path('js/administration.js')) }}" defer></script>
</x-layouts.layout>
{{-- AKHIR Halaman pemantauan dan peninjauan izin --}}
