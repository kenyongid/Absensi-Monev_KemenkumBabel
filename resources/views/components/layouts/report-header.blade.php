@props(['heading', 'office', 'period', 'backUrl', 'backLabel'])

<nav class="print-toolbar no-print" aria-label="Aksi laporan">
    <a href="{{ $backUrl }}" class="app-action app-action-secondary">{{ $backLabel }}</a>
    <button type="button" onclick="window.print()" class="app-action">Cetak / Simpan PDF</button>
</nav>

<header class="print-report-header">
    <img src="{{ asset('kemenkum.png') }}" alt="Logo Kementerian Hukum" width="64" height="76">
    <div>
        <p class="print-report-office">{{ $office }}</p>
        <h1>{{ $heading }}</h1>
        <p class="print-report-period">{{ $period }}</p>
        {{ $slot }}
    </div>
</header>
