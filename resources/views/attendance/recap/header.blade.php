<img src="{{ asset('kemenkum.png') }}" alt="Logo Kementerian Hukum" width="48" height="48"
    class="mb-2 size-12 object-contain">
<x-layouts.page-heading title="Rekap kehadiran dan Monev" :description="$monthName">
    <a href="{{ route('attendance.index') }}" class="app-action app-action-secondary">{{ $canManageAll ? 'Monev dan kalender' : 'Absensi hari ini' }}</a>
    <a href="{{ route('attendance.print', ['month' => $month, 'year' => $year, 'user_id' => $selectedUserId, 'status' => $statusFilter]) }}"
        target="_blank" rel="noopener" class="app-action">Cetak rekap</a>
</x-layouts.page-heading>
