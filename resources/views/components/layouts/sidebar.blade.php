@props(['active' => '', 'mobile' => false])

@php
    $role = auth()->user()->role;
    $links = [
        ['dashboard', 'Ringkasan', 'fa-chart-column', ['dashboard'], auth()->user()->canMonitorAttendance()],
        ['attendance.index', auth()->user()->canMonitorAttendance() ? 'Monev dan kalender' : 'Absensi', 'fa-calendar-check', ['attendance', 'attendance_settings'], true],
        ['attendance.recap', 'Rekap', 'fa-file-lines', ['attendance_recap'], true],
        ['administration.index', 'Izin dan cuti', 'fa-clipboard-list', ['administration'], true],
        ['admin.index', 'Pegawai', 'fa-users', ['admin'], $role === 'admin'],
    ];
@endphp

@if($mobile)
<dialog id="app-sidebar-drawer" class="app-sidebar-drawer" aria-labelledby="app-sidebar-drawer-title">
    <div class="app-sidebar-drawer-heading">
        <h2 id="app-sidebar-drawer-title">Menu SIJARIN</h2>
        <form method="dialog">
            <button type="submit" class="app-action app-action-secondary">Tutup</button>
        </form>
    </div>
@else
<aside class="app-sidebar" id="app-sidebar">
@endif
    <nav class="app-navigation" aria-label="Navigasi utama">
        @foreach($links as [$route, $label, $icon, $pages, $visible])
            @continue(!$visible)
            <a class="app-nav-link" href="{{ route($route) }}" @if(in_array($active, $pages, true)) aria-current="page" @endif>
                <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
@if($mobile)
</dialog>
@else
</aside>
@endif
