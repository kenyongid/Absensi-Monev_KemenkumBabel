<x-layouts.page-heading title="Ringkasan kehadiran" :description="$today . ' · ' . $office->office_name">
    <a href="{{ route('dashboard.printToday') }}" target="_blank" rel="noopener" class="app-action app-action-secondary">
        Cetak laporan harian
    </a>
</x-layouts.page-heading>
