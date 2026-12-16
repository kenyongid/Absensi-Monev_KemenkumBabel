{{-- AWAL Pengingat kelengkapan Monev dan absen pulang --}}
@if($hasCheckedIn && !$attendanceClosed && (!$todayApprovedLeave || $monevDate !== $todayDate))
    @php($remainingMonev = max(0, $minCheckoutActivities - $activityCount))
    <aside class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-slate-800"
        aria-labelledby="attendance-reminder-title">
        <h2 id="attendance-reminder-title" class="mb-1 font-bold text-emerald-950">Pengingat untuk presensi hari ini</h2>
        <ul class="space-y-1">
            <li>
                <strong>Monev</strong>
                @if(!$remainingMonev)
                    · Lengkap, {{ $activityCount }} kegiatan tercatat.
                @elseif($canSubmitMonev)
                    · Masih kurang {{ $remainingMonev }} kegiatan. <a href="#monev-section" class="font-semibold text-blue-800 underline">Isi Monev</a>
                @else
                    · {{ $activityCount }} dari {{ $minCheckoutActivities }} kegiatan tercatat. Waktu pengisian telah berakhir.
                @endif
            </li>
            <li>
                <strong>Absen pulang</strong>
                @if($checkoutAttendance?->check_out_time)
                    · Sudah tercatat.
                @elseif(!$canCheckOut)
                    · Dibuka pukul {{ $checkOutStartTime }} WIB.
                @elseif($remainingMonev)
                    · Lengkapi Monev untuk absen pulang.
                @else
                    · Sudah bisa dilakukan. <a href="#presensi-hari-ini" class="font-semibold text-blue-800 underline">Absen pulang</a>
                @endif
            </li>
        </ul>
    </aside>
@endif
{{-- AKHIR Pengingat kelengkapan Monev dan absen pulang --}}
