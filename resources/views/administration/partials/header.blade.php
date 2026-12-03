<x-layouts.page-heading title="Izin dan cuti" description="Pantau status pengajuan izin, sakit, dan cuti.">
    @if(auth()->user()->canSubmitAttendance())
        <a href="{{ route('administration.create') }}" class="app-action">Buat pengajuan</a>
    @endif
</x-layouts.page-heading>
