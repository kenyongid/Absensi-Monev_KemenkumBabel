<x-layouts.page-heading title="Rekap kehadiran dan Monev" :description="$monthName">
    <a href="{{ route('attendance.index') }}" class="app-action app-action-secondary">Absensi hari ini</a>
    <a href="{{ route('attendance.print', ['month' => $month, 'year' => $year, 'user_id' => $selectedUserId, 'status' => $statusFilter]) }}"
        target="_blank" rel="noopener" class="app-action">Cetak rekap</a>
</x-layouts.page-heading>
