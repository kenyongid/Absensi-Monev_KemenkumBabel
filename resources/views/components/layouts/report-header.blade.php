@props(['heading', 'period', 'backUrl', 'backLabel'])

<nav class="print-toolbar no-print" aria-label="Aksi laporan">
    <a href="{{ $backUrl }}" class="app-action app-action-secondary">{{ $backLabel }}</a>
    <button type="button" onclick="window.print()" class="app-action">Cetak / Simpan PDF</button>
</nav>

<x-layouts.document-letterhead />
<div class="document-title">
    <h1>{{ $heading }}</h1>
    <p>{{ $period }}</p>
    {{ $slot }}
</div>
