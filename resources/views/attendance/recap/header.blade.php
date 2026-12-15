<x-layouts.brand-mark size="64" alt="Emblem PARAI dengan lambang Pengayoman" class="mb-2 object-contain" />
<x-layouts.page-heading title="Rekap kehadiran dan Monev" :description="$monthName">
    <a href="{{ route('attendance.index') }}" class="app-action app-action-secondary">{{ $canManageAll ? 'Monev dan kalender' : 'Absensi hari ini' }}</a>
    @if(in_array(auth()->user()->role, ['admin', 'supervisor'], true))
        <a href="{{ route('attendance.recap-requests.index') }}" class="app-action">Tinjau permintaan rekap</a>
    @endif
    @if($canManageAll)
        <a href="{{ route('attendance.print', ['month' => $month, 'year' => $year, 'user_id' => $selectedUserId, 'status' => $statusFilter]) }}"
            target="_blank" rel="noopener" class="app-action app-action-secondary">Cetak rekap pemantauan</a>
    @endif
</x-layouts.page-heading>
