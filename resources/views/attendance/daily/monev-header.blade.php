{{-- Monev Header Banner --}}
<div class="flex flex-col md:flex-row items-start md:items-center justify-between pb-4 border-b gap-4 mb-6">
    <div class="flex items-center gap-3">
        <div class="size-12 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
            <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
        </div>
        <div>
            <div class="flex items-center gap-2">
                @if(auth()->user()->role === 'admin')
                    <h2 class="text-xl font-bold text-gray-800">Monitoring Monev Aktivitas Seluruh Pegawai Non-ASN</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">
                        {{ $activityCount }} Kegiatan Terlaporkan Hari Ini
                    </span>
                @else
                    <h2 class="text-xl font-bold text-gray-800">Monev Aktivitas & Kegiatan Harian Pegawai</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">
                        {{ $activityCount }} / 10 Kegiatan
                    </span>
                @endif
            </div>
            <p class="text-xs text-gray-500 mt-0.5">
                @if(auth()->user()->role === 'admin')
                    Memantau seluruh uraian tugas dan kendala lapangan yang dilaporkan oleh Satpam, Driver, dan Petugas Kebersihan hari ini.
                @else
                    Catat laporan aktivitas tugas harian Anda (Maksimal 10 kegiatan per hari, batas pengisian pukul <strong class="text-indigo-700">{{ $monevClosingTime }} WIB</strong>).
                @endif
            </p>
        </div>
    </div>

    <div>
        @if($user->role !== 'admin' && !$hasCheckedIn)
            <span class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-bold bg-gray-50 text-gray-700 border border-gray-200">
                Lakukan absen masuk hari ini untuk mengisi aktivitas Monev.
            </span>
        @elseif(!$isBeforeClosingTime)
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                <span class="size-2 rounded-full bg-rose-500"></span>
                Pengisian Ditutup (Melebihi {{ $monevClosingTime }} WIB)
            </span>
        @elseif($activityCount >= 10)
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                <span class="size-2 rounded-full bg-amber-500"></span>
                Batas Maksimal 10 Kegiatan Tercapai
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="size-2 rounded-full bg-emerald-500 animate-ping"></span>
                Pengisian Dibuka (Sisa: {{ 10 - $activityCount }} kegiatan s/d {{ $monevClosingTime }} WIB)
            </span>
        @endif
    </div>
</div>
