<x-layouts.page-heading title="Absensi dan Monev" :description="$today">
    <a href="{{ route('administration.create') }}" class="app-action app-action-secondary">Ajukan izin atau cuti</a>
    <a href="{{ route('attendance.recap') }}" class="app-action app-action-secondary">Lihat rekap</a>
    @if($user->role === 'admin')
        <a href="{{ route('attendance.settings') }}" class="app-action">Pengaturan absensi</a>
    @endif
</x-layouts.page-heading>
