{{-- AWAL Informasi sisa kuota cuti tahunan --}}
<div class="mb-4 space-y-2">
    @foreach($annualLeaveBalances as $balance)
        <section class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-950" aria-label="Kuota cuti tahunan {{ $balance['year'] }}">
            <p class="font-semibold">Sisa cuti tahunan {{ $balance['year'] }}</p>
            <p class="mt-1"><strong>{{ $balance['remaining'] }} hari kerja</strong> dari {{ $balance['limit'] }} hari kerja.</p>
            <p class="mt-1 text-xs text-slate-700">Disetujui {{ $balance['used'] }} hari kerja. Menunggu persetujuan {{ $balance['pending'] }} hari kerja.</p>
            <p class="mt-1 text-xs text-slate-700">Cuti Tahunan dan Izin Sakit memakai kuota yang sama.</p>
            @if($balance['pending'])
                <p class="mt-1 text-xs text-slate-700">Tersedia untuk pengajuan lain {{ $balance['available'] }} hari kerja.</p>
            @endif
        </section>
    @endforeach
</div>
{{-- AKHIR Informasi sisa kuota cuti tahunan --}}
