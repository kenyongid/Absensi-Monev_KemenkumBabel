<section id="kalender" aria-labelledby="kalender-title" class="bg-white border rounded-xl p-4 md:p-6 shadow-sm mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 id="kalender-title" class="text-lg font-bold text-gray-800">Kalender Absensi</h2>
            @if($user->canSubmitAttendance())
                <p class="text-sm text-gray-600">Gunakan tanggal berjalan untuk presensi. Absen pulang Shift 2 tercatat pada tanggal mulai shift.</p>
            @endif
        </div>
        <nav aria-label="Bulan kalender absensi" class="flex items-center gap-3 text-sm">
            <a class="text-blue-700" aria-label="Bulan sebelumnya" href="{{ route('attendance.index', ['calendar_month' => $calendarStart->copy()->subMonth()->format('Y-m')]) }}#kalender">←</a>
            <span class="font-semibold">{{ $calendarStart->locale('id')->translatedFormat('F Y') }}</span>
            <a class="text-blue-700" aria-label="Bulan berikutnya" href="{{ route('attendance.index', ['calendar_month' => $calendarStart->copy()->addMonth()->format('Y-m')]) }}#kalender">→</a>
            <a class="text-blue-700 underline" href="{{ route('attendance.index') }}#kalender">Hari ini</a>
        </nav>
    </div>

    @if($securityShifts)
        <p class="mb-3 text-sm text-gray-600">
            @foreach($securityShifts as $shift)
                {{ $shift['label'] }} {{ $shift['start'] }}–{{ $shift['end'] }} WIB{{ !$loop->last ? ' · ' : '' }}
            @endforeach
        </p>
    @else
        <p class="mb-3 text-sm text-gray-600">
            Senin–Kamis {{ $checkInStartTime }}–{{ substr($office->check_out_start, 0, 5) }} WIB · Jumat {{ $checkInStartTime }}–{{ \App\Support\WorkCalendar::FRIDAY_CHECKOUT_TIME }} WIB.
        </p>
    @endif

    <ul class="mb-3 flex flex-wrap gap-x-4 gap-y-2 text-xs text-slate-800" aria-label="Keterangan warna kalender">
        <li class="inline-flex items-center gap-2"><span class="size-3 rounded-sm border border-red-500 bg-red-100" aria-hidden="true"></span> Libur</li>
        <li class="inline-flex items-center gap-2"><span class="size-3 rounded-sm border border-amber-500 bg-amber-100" aria-hidden="true"></span> Peringatan</li>
        @if($user->role !== 'outsourcing')
            <li class="inline-flex items-center gap-2"><span class="size-3 rounded-sm border border-blue-500 bg-blue-100" aria-hidden="true"></span> Agenda Kanwil</li>
        @endif
    </ul>

    <div class="overflow-x-auto">
        <table class="w-full table-fixed min-w-[650px] text-sm">
            <thead class="bg-gray-50 text-gray-700">
                <tr>
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                        <th scope="col" class="p-2 text-left">{{ $weekday }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @for($week = $calendarStart->copy()->startOfWeek(1); $week->lte($calendarEnd); $week->addWeek())
                    <tr>
                        @for($day = $week->copy(); $day->lt($week->copy()->addWeek()); $day->addDay())
                            @if($day->month !== $calendarStart->month)
                                <td class="border bg-gray-50"></td>
                            @else
                                @php
                                    $date = $day->toDateString();
                                    $daySchedule = \App\Support\WorkCalendar::schedule($day, $holidays);
                                    $dayOff = \App\Support\WorkCalendar::isDayOff($daySchedule);
                                    $record = $calendarAttendances->get($date);
                                    $events = $commemorations->get($date, collect());
                                    $agenda = $agendas->get($date);
                                    $dayColor = match (true) {
                                        $dayOff => 'bg-red-100',
                                        $agenda !== null => 'bg-blue-100',
                                        $events->isNotEmpty() => 'bg-amber-100',
                                        default => '',
                                    };
                                    $label = match ($daySchedule) {
                                        'nasional' => $holidays->get($date),
                                        'libur' => $securityShifts ? 'Shift Satpam' : 'Libur kerja',
                                        default => $securityShifts ? 'Shift Satpam' : 'Masuk kantor',
                                    };
                                @endphp
                                <td class="border align-top p-2 {{ $dayColor }}">
                                    <time datetime="{{ $date }}" @class(['font-semibold', 'rounded-full bg-slate-900 px-1.5 text-white' => $date === $todayDate]) @if($date === $todayDate) aria-current="date" @endif>{{ $day->day }}</time>
                                    <div class="{{ $dayOff ? 'text-rose-800' : 'text-gray-700' }}">{{ $label }}</div>
                                    @if($daySchedule === 'nasional' && $securityShifts)
                                        <p class="text-xs text-gray-600">Shift Satpam tetap berlaku</p>
                                    @endif
                                    @foreach($events as $event)
                                        <p class="mt-1 rounded bg-amber-100 px-1 break-words text-xs font-semibold text-amber-950">{{ $event->name }}</p>
                                    @endforeach
                                    @if($agenda)
                                        <a href="#agenda-{{ $date }}" class="mt-1 block break-words rounded bg-blue-100 px-1 text-xs font-semibold text-blue-950 underline">{{ $agenda->title }}</a>
                                    @endif
                                    @if($record?->check_in_time)
                                        <p class="text-emerald-700">Masuk {{ substr($record->check_in_time, 0, 5) }}</p>
                                        @if($record->check_out_time)
                                            <p class="text-emerald-700">Pulang {{ substr($record->check_out_time, 0, 5) }}</p>
                                        @endif
                                    @elseif((!$dayOff || $securityShifts) && in_array($record?->status, ['izin', 'sakit', 'alpha'], true))
                                        <p class="text-gray-600">{{ $record->status === 'alpha' ? 'Tidak Masuk' : ucfirst($record->status) }}</p>
                                    @endif
                                    @if($date === $todayDate && !$attendanceClosed && $user->canSubmitAttendance())
                                        <a class="text-blue-700 underline" href="#presensi-hari-ini">Presensi hari ini</a>
                                    @endif
                                </td>
                            @endif
                        @endfor
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

</section>
