<x-layouts.page-heading :title="$user->canMonitorAttendance() ? 'Monev dan kalender' : 'Absensi dan Monev'" :description="$today">
    @if($user->canSubmitAttendance())
        <a href="{{ route('administration.create') }}" class="app-action app-action-secondary">Ajukan izin atau cuti</a>
    @endif
    <a href="{{ route('attendance.recap') }}" class="app-action app-action-secondary">Lihat rekap</a>
    @if($user->role === 'admin')
        <a href="{{ route('attendance.settings') }}" class="app-action">Pengaturan absensi</a>
    @endif
</x-layouts.page-heading>
