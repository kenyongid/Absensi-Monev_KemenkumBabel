<x-layouts.metrics :values="[
    'Total pengajuan' => $stats['total'],
    'Menunggu' => $stats['pending'],
    'Disetujui' => $stats['approved'],
    'Ditolak' => $stats['rejected'],
    'Izin sakit' => $stats['sakit'],
    'Cuti tahunan' => $stats['cuti'],
]" />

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
                        @if(auth()->user()->role !== 'outsourcing')
                            - {{ $categories[$al->leave_category] ?? $al->leave_category }}
                        @endif
                        (s/d {{ \Carbon\Carbon::parse($al->end_date)->translatedFormat('d M') }})
                    </span>
                </div>
            @endforeach
        </div>
    </div>
@endif
