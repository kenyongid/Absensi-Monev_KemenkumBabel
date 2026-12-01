@props(['active' => ''])

@php
    $role = auth()->user()->role;
    $links = [
        ['dashboard', 'Ringkasan', 'fa-chart-column', ['dashboard'], in_array($role, ['admin', 'supervisor'], true)],
        ['attendance.index', 'Absensi', 'fa-calendar-check', ['attendance', 'attendance_settings'], true],
        ['attendance.recap', 'Rekap', 'fa-file-lines', ['attendance_recap'], true],
        ['administration.index', 'Izin dan cuti', 'fa-clipboard-list', ['administration'], true],
        ['admin.index', 'Pegawai', 'fa-users', ['admin'], $role === 'admin'],
    ];
@endphp

<aside class="app-sidebar" id="app-sidebar">
    <nav class="app-navigation" aria-label="Navigasi utama">
        @foreach($links as [$route, $label, $icon, $pages, $visible])
            @continue(!$visible)
            <a class="app-nav-link" href="{{ route($route) }}" @if(in_array($active, $pages, true)) aria-current="page" @endif>
                <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
</aside>
