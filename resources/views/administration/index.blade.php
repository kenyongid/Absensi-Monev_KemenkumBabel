<x-layouts.layout :title="$title" :active="$active">
    <div class="max-w-7xl mx-auto">
        @include('administration.partials.header')

        @include('administration.partials.summary')

        @include('administration.partials.filters')

        @include('administration.partials.leave-table')
    </div>

    @include('administration.partials.modals')

    <script src="{{ asset('js/administration.js') }}?v={{ filemtime(public_path('js/administration.js')) }}" defer></script>
</x-layouts.layout>
