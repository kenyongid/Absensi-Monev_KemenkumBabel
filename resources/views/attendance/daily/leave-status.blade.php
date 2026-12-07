{{-- AWAL Status izin dan cuti pada halaman presensi --}}
@if($todayApprovedLeave)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
        <div>
            <p class="font-semibold text-emerald-900">Izin disetujui</p>
            <p class="mt-1 text-sm text-emerald-900">
                {{ ucfirst(str_replace('_', ' ', $todayApprovedLeave->leave_category)) }}
                · {{ \Carbon\Carbon::parse($todayApprovedLeave->start_date)->locale('id')->translatedFormat('d M') }}
                – {{ \Carbon\Carbon::parse($todayApprovedLeave->end_date)->locale('id')->translatedFormat('d M Y') }}
            </p>
        </div>
        <a href="{{ route('administration.print', $todayApprovedLeave->id) }}" target="_blank" rel="noopener"
            class="app-action app-action-secondary">Unduh bukti izin</a>
    </div>
@elseif($userPendingLeave)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4">
        <div>
            <p class="font-semibold text-amber-900">Pengajuan menunggu persetujuan</p>
            <p class="mt-1 text-sm text-amber-900">{{ ucfirst(str_replace('_', ' ', $userPendingLeave->leave_category)) }}</p>
        </div>
        <a href="{{ route('administration.index') }}" class="app-action app-action-secondary">Lihat pengajuan</a>
    </div>
@endif
{{-- AKHIR Status izin dan cuti pada halaman presensi --}}
