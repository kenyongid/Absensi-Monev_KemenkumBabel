{{-- AWAL Informasi sisa kuota cuti tahunan --}}
<section class="mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-950" aria-label="Kuota cuti tahunan">
    <p class="font-semibold">Sisa cuti tahunan {{ $annualLeaveBalance['year'] }}</p>
    <p class="mt-1"><strong>{{ $annualLeaveBalance['remaining'] }} hari kerja</strong> dari {{ $annualLeaveBalance['limit'] }} hari kerja.</p>
    <p class="mt-1 text-xs text-slate-700">Pengajuan yang menunggu persetujuan dan yang sudah disetujui ikut memakai kuota.</p>
</section>
{{-- AKHIR Informasi sisa kuota cuti tahunan --}}
