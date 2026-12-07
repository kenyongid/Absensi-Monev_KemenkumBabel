<x-layouts.page-heading title="Ringkasan kehadiran" :description="$today . ' · ' . $office->office_name">
    {{-- AWAL Form filter tanggal ringkasan --}}
    <form method="GET" action="{{ route('dashboard') }}" class="dashboard-date-filter">
        <label for="dashboard-date">Tanggal kehadiran</label>
        <input id="dashboard-date" type="date" name="date" value="{{ $todayDate }}"
            min="1900-01-01" max="{{ $currentDate }}" required data-dashboard-date>
        <button type="submit" class="app-action app-action-secondary">Tampilkan</button>
    </form>
    {{-- AKHIR Form filter tanggal ringkasan --}}
    @if(auth()->user()->role !== 'outsourcing')
    <a href="{{ route('dashboard.printToday', ['date' => $todayDate]) }}" target="_blank" rel="noopener" class="app-action app-action-secondary">
        Cetak laporan harian
    </a>
    @endif
</x-layouts.page-heading>

@if(auth()->user()->role === 'outsourcing')
    @if($company = auth()->user()->employee?->outsourcingCompany)
        <p class="mb-4 rounded-lg bg-blue-50 p-3 text-sm text-blue-900">
            Perusahaan Outsourcing <strong class="ml-1">{{ $company->name }}</strong>
        </p>
    @else
        <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
            Akun ini belum terhubung ke perusahaan Outsourcing. Hubungi Admin untuk menetapkan perusahaan.
        </p>
    @endif
@endif
