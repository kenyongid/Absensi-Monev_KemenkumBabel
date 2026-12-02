<div class="mb-5 flex flex-wrap items-start justify-between gap-3 border-b pb-4">
    <div>
        @if($user->canMonitorAttendance())
            <h2 class="text-lg font-bold text-gray-900">Kegiatan Monev pegawai</h2>
            <p class="mt-1 text-sm text-gray-600">{{ $activityCount }} kegiatan dilaporkan hari ini.</p>
        @else
            <h2 class="text-lg font-bold text-gray-900">Kegiatan Monev {{ $monevDate === $todayDate ? 'hari ini' : \Carbon\Carbon::parse($monevDate)->format('d/m/Y') }}</h2>
            <p class="mt-1 text-sm text-gray-600">
                {{ $activityCount }} dari 10 kegiatan tercatat. Minimal {{ $minCheckoutActivities }} kegiatan untuk absen pulang.
                @if($monevClosingTime)
                    Batas pengisian pukul {{ $monevClosingTime }} WIB.
                @else
                    Pengisian dibuka sampai absen pulang shift malam.
                @endif
            </p>
        @endif
    </div>

    @if($user->canSubmitAttendance())
        @if(!$hasCheckedIn)
            <span class="text-sm text-gray-600">Absen masuk untuk mulai mengisi Monev.</span>
        @elseif(!$isBeforeClosingTime)
            <span class="text-sm font-semibold text-rose-700">Pengisian ditutup</span>
        @elseif($activityCount >= 10)
            <span class="text-sm font-semibold text-amber-800">Batas 10 kegiatan tercapai</span>
        @endif
    @endif
</div>
