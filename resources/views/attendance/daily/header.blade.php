{{-- Header Banner --}}
<div class="bg-gradient-to-r from-blue-700 to-indigo-800 text-white rounded-2xl p-6 shadow-lg mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <div class="inline-flex items-center gap-2 bg-blue-500/30 text-blue-100 text-xs px-3 py-1 rounded-full font-medium mb-2 backdrop-blur-sm">
            <span class="size-2 rounded-full bg-emerald-400 animate-pulse"></span>
            Sistem Presensi & Monev Pegawai Non-ASN
        </div>
        <h1 class="text-2xl font-bold">Selamat Datang, {{ $user->name }}</h1>
        <p class="text-blue-100 text-sm mt-1">
            Jabatan / Role: <span class="font-bold underline">{{ $user->employee?->role?->name ?? ($user->role === 'supervisor' ? 'Kabag / Koordinator' : ($user->role === 'admin' ? 'Administrator' : 'Tenaga Non-ASN')) }}</span> | Hari: {{ $today }}
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('administration.create') }}"
            style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); color: #ffffff !important; border: 2px solid #facc15; box-shadow: 0 4px 14px rgba(234, 88, 12, 0.4);"
            class="btn-colorful px-5 py-2.5 hover:opacity-95 text-white rounded-xl text-xs sm:text-sm font-extrabold transition flex items-center gap-2 transform active:scale-95 active:shadow-inner cursor-pointer">
            <svg class="size-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>Ajukan Izin / Cuti</span>
        </a>
        <a href="{{ route('attendance.recap') }}"
            style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff !important; border: 1px solid rgba(255,255,255,0.3);"
            class="btn-colorful px-4 py-2.5 hover:opacity-95 text-white rounded-xl text-xs sm:text-sm font-bold shadow-md hover:shadow-lg transition flex items-center gap-2 transform active:scale-95 cursor-pointer">
            <svg class="size-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>Lihat Rekap Absensi</span>
        </a>
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('attendance.settings') }}" class="px-3 py-2.5 bg-blue-950/70 hover:bg-blue-900 text-white rounded-xl text-sm font-semibold border border-white/20 shadow-md transition flex items-center gap-1.5" title="Pengaturan Lokasi Kantor">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </a>
        @endif
    </div>
</div>

{{-- Status Izin / Cuti Khusus untuk Pegawai Hari Ini --}}
@if(isset($todayApprovedLeave) && $todayApprovedLeave)
    <div class="bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 text-white rounded-2xl p-4 sm:p-5 shadow-lg mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-2 border-emerald-300">
        <div class="flex items-center gap-3">
            <span class="p-3 bg-white/20 rounded-2xl text-white backdrop-blur-md">
                <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </span>
            <div>
                <div class="font-extrabold text-base flex items-center gap-2">
                    <span>Status Hari Ini: Anda Sedang Dalam Masa Izin Resmi</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs bg-white text-emerald-800 font-black">DISETUJUI</span>
                </div>
                <p class="text-emerald-100 text-xs sm:text-sm mt-0.5">
                    Permohonan: <strong class="text-white">{{ ucfirst(str_replace('_', ' ', $todayApprovedLeave->leave_category)) }}</strong>
                    ({{ \Carbon\Carbon::parse($todayApprovedLeave->start_date)->translatedFormat('d M') }} s/d {{ \Carbon\Carbon::parse($todayApprovedLeave->end_date)->translatedFormat('d M Y') }}). Anda tidak dikenakan sanksi absensi.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('administration.print', $todayApprovedLeave->id) }}" target="_blank"
                class="btn-colorful px-4 py-2 bg-white text-emerald-900 hover:bg-emerald-50 rounded-xl text-xs font-black shadow-md transition flex items-center gap-1.5 border-2 border-emerald-300">
                <svg class="size-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                Download Bukti Cuti (TTD QR)
            </a>
        </div>
    </div>
@elseif(isset($userPendingLeave) && $userPendingLeave)
    <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white rounded-2xl p-4 sm:p-5 shadow-lg mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-2 border-yellow-300">
        <div class="flex items-center gap-3">
            <span class="p-3 bg-white/20 rounded-2xl text-white backdrop-blur-md">
                <svg class="size-6 animate-spin" style="animation-duration: 3s;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </span>
            <div>
                <div class="font-extrabold text-base flex items-center gap-2">
                    <span>Pengajuan Izin / Cuti Anda Sedang Menunggu Persetujuan Atasan</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs bg-white text-orange-800 font-black">MENUNGGU</span>
                </div>
                <p class="text-amber-100 text-xs sm:text-sm mt-0.5">
                    Permohonan: <strong class="text-white">{{ ucfirst(str_replace('_', ' ', $userPendingLeave->leave_category)) }}</strong> telah terkirim. Anda dapat memantau status atau membatalkannya di Halaman Tunggu.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('administration.index') }}"
                class="btn-colorful px-4 py-2 bg-white text-orange-900 hover:bg-yellow-50 rounded-xl text-xs font-black shadow-md transition flex items-center gap-1.5 border-2 border-yellow-400">
                Lihat Halaman Tunggu
            </a>
        </div>
    </div>
@endif
