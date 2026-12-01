{{-- Dashboard Statistik Cards --}}
<div class="grid grid-cols-2 md:grid-cols-6 gap-3 mb-6">
    <div class="bg-white border rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Izin</div>
        <div class="text-2xl font-extrabold text-gray-800 mt-1" data-count-up>{{ $stats['total'] }}</div>
        <div class="text-[11px] text-gray-500">Semua Permohonan</div>
    </div>
    <div class="bg-white border border-amber-200 rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Pending</div>
        <div class="text-2xl font-extrabold text-amber-700 mt-1" data-count-up>{{ $stats['pending'] }}</div>
        <div class="text-[11px] text-amber-500">Menunggu Atasan</div>
    </div>
    <div class="bg-white border border-emerald-200 rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Disetujui</div>
        <div class="text-2xl font-extrabold text-emerald-700 mt-1" data-count-up>{{ $stats['approved'] }}</div>
        <div class="text-[11px] text-emerald-500">Izin Diterima</div>
    </div>
    <div class="bg-white border border-rose-200 rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold text-rose-600 uppercase tracking-wider">Ditolak</div>
        <div class="text-2xl font-extrabold text-rose-700 mt-1" data-count-up>{{ $stats['rejected'] }}</div>
        <div class="text-[11px] text-rose-500">Tidak Diizinkan</div>
    </div>
    <div class="bg-white border border-purple-200 rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold text-purple-600 uppercase tracking-wider">Izin Sakit</div>
        <div class="text-2xl font-extrabold text-purple-700 mt-1" data-count-up>{{ $stats['sakit'] }}</div>
        <div class="text-[11px] text-purple-500">Surat Dokter</div>
    </div>
    <div class="bg-white border border-blue-200 rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold text-blue-600 uppercase tracking-wider">Cuti Tahunan</div>
        <div class="text-2xl font-extrabold text-blue-700 mt-1" data-count-up>{{ $stats['cuti'] }}</div>
        <div class="text-[11px] text-blue-500">Hak Cuti Non-ASN</div>
    </div>
</div>

{{-- Banner: Pegawai Sedang Izin/Sakit Hari Ini --}}
@if($activeLeavesToday->isNotEmpty())
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6 shadow-sm">
        <div class="flex items-center gap-2 mb-2">
            <svg class="size-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <h3 class="text-sm font-bold text-amber-900">Pegawai Non-ASN Sedang Izin / Sakit Hari Ini ({{ $todayFormatted }}):</h3>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach($activeLeavesToday as $al)
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-white border border-amber-300 rounded-lg text-xs shadow-sm">
                    <span class="font-bold text-gray-800">{{ $al->user?->name }}</span>
                    <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-semibold">
                        {{ $al->user?->employee?->role?->name ?? 'Non-ASN' }}
                    </span>
                    <span class="text-amber-700 font-medium">
                        - {{ $categories[$al->leave_category] ?? $al->leave_category }}
                        (s/d {{ \Carbon\Carbon::parse($al->end_date)->translatedFormat('d M') }})
                    </span>
                </div>
            @endforeach
        </div>
    </div>
@endif
