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

    @php
        $tracksAttendance = $user->canSubmitAttendance();
        $accountStartDate = $user->created_at?->toDateString();
        $legend = $tracksAttendance ? ['present' => 'Masuk', 'leave' => 'Izin / Cuti', 'absent' => 'Tidak Masuk'] : [];
        $legend += ['holiday' => 'Libur', 'commemoration' => 'Peringatan'];
        if ($user->role !== 'outsourcing') {
            $legend['agenda'] = 'Agenda Kanwil';
        }
    @endphp
    <ul class="mb-3 flex flex-wrap gap-x-4 gap-y-2 text-xs text-slate-800" aria-label="Keterangan warna kalender">
        @foreach($legend as $tone => $description)
            <li class="inline-flex items-center gap-2">
                <span class="calendar-swatch size-3 rounded-sm" data-calendar-tone="{{ $tone }}" aria-hidden="true"></span>
                {{ $description }}
            </li>
        @endforeach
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
                                    $workday = !$dayOff || (bool) $securityShifts;
                                    $checkedIn = $record?->check_in_time && !in_array($record->status, ['izin', 'sakit'], true);
                                    $leave = $workday && !$checkedIn ? $calendarLeaves->first(fn ($item) => $item->approved_work_dates !== null
                                        ? in_array($date, $item->approved_work_dates, true)
                                        : $item->start_date <= $date && $date <= $item->end_date) : null;

                                    // Tanpa jadwal giliran, hari kosong Satpam belum bisa dianggap absen.
                                    $missedRegularWorkday = $tracksAttendance && !$securityShifts && !$dayOff
                                        && $accountStartDate !== null && $date >= $accountStartDate
                                        && ($date < $todayDate || ($date === $todayDate && $checkInClosed));
                                    $status = match (true) {
                                        $checkedIn => 'hadir',
                                        !$workday => null,
                                        $record?->status === 'sakit' || ($record?->status !== 'izin' && $leave?->leave_category === 'cuti_sakit') => 'sakit',
                                        $leave?->leave_category !== 'cuti_sakit' && str_starts_with($leave?->leave_category ?? '', 'cuti_') => 'cuti',
                                        $record?->status === 'izin' || $leave !== null => 'izin',
                                        $record?->status === 'alpha' || $missedRegularWorkday => 'alpha',
                                        default => null,
                                    };
                                    $holidayLabel = match ($daySchedule) {
                                        'nasional' => $holidays->get($date),
                                        'libur' => $securityShifts ? null : 'Libur kerja',
                                        default => null,
                                    };
                                    $dayTone = match ($status) {
                                        'hadir' => 'present',
                                        'izin', 'cuti', 'sakit' => 'leave',
                                        'alpha' => 'absent',
                                        default => match (true) {
                                            $holidayLabel !== null => 'holiday',
                                            $events->isNotEmpty() => 'commemoration',
                                            $agenda !== null => 'agenda',
                                            default => null,
                                        },
                                    };
                                @endphp
                                <td class="calendar-day border align-top p-2" @if($dayTone) data-calendar-tone="{{ $dayTone }}" @endif>
                                    <time datetime="{{ $date }}" @class(['font-semibold', 'rounded-full px-1.5 ring-1 ring-current' => $date === $todayDate]) @if($date === $todayDate) aria-current="date" @endif>{{ $day->day }}</time>
                                    @if($holidayLabel !== null)
                                        <p class="calendar-day-label mt-1 rounded px-1 text-xs font-semibold" data-calendar-tone="holiday">{{ $holidayLabel }}</p>
                                    @elseif($status === null)
                                        <p>{{ $securityShifts ? 'Shift Satpam' : 'Masuk kantor' }}</p>
                                    @endif
                                    @if($daySchedule === 'nasional' && $securityShifts)
                                        <p class="text-xs">Shift Satpam tetap berlaku</p>
                                    @endif
                                    @foreach($events as $event)
                                        <p class="calendar-day-label mt-1 rounded px-1 text-xs font-semibold" data-calendar-tone="commemoration">{{ $event->name }}</p>
                                    @endforeach
                                    @if($agenda)
                                        @if($user->role === 'admin')
                                            <a href="#agenda-{{ $date }}" class="mt-1 block break-words rounded bg-blue-100 px-1 text-xs font-semibold text-blue-950 underline">{{ $agenda->title }}</a>
                                        @else
                                            <details class="mt-1 break-words rounded bg-blue-100 px-1 text-xs text-blue-950">
                                                <summary class="cursor-pointer font-semibold underline">{{ $agenda->title }}</summary>
                                                <p class="mt-1 whitespace-pre-line">{{ $agenda->note }}</p>
                                            </details>
                                        @endif
                                    @endif
                                    @if($status === 'hadir')
                                        <p class="font-semibold">Masuk {{ substr($record->check_in_time, 0, 5) }}</p>
                                        @if($record->check_out_time)
                                            <p>Pulang {{ substr($record->check_out_time, 0, 5) }}</p>
                                        @endif
                                    @elseif($status !== null)
                                        <p class="font-semibold">{{ ['izin' => 'Izin', 'cuti' => 'Cuti', 'sakit' => 'Izin Sakit', 'alpha' => 'Tidak Masuk'][$status] }}</p>
                                    @endif
                                    @if($date === $todayDate && !$attendanceClosed && $user->canSubmitAttendance())
                                        <a class="font-semibold underline" href="#presensi-hari-ini">Presensi hari ini</a>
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
