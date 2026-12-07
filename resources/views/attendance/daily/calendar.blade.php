<section id="kalender" aria-labelledby="kalender-title" class="bg-white border rounded-xl p-4 md:p-6 shadow-sm mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 id="kalender-title" class="text-lg font-bold text-gray-800">Kalender Absensi</h2>
            @if($user->canSubmitAttendance())
                <p class="text-sm text-gray-600">Presensi hanya dapat dikirim pada hari berjalan, pukul 00.00–23.59 WIB, sesuai jam pulang atau jadwal shift.</p>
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
        <p class="mb-3 text-sm text-gray-600">Satpam mengikuti jadwal shift, termasuk shift malam yang melewati tengah malam.</p>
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
                                        'libur' => 'Libur kerja',
                                        'wfa' => $securityShifts ? 'Shift Satpam' : 'WFA',
                                        default => $securityShifts ? 'Shift Satpam' : 'Masuk kantor',
                                    };
                                @endphp
                                <td class="border align-top p-2 {{ $dayColor }}">
                                    <time datetime="{{ $date }}" @class(['font-semibold', 'rounded-full bg-slate-900 px-1.5 text-white' => $date === $todayDate]) @if($date === $todayDate) aria-current="date" @endif>{{ $day->day }}</time>
                                    <div class="{{ $dayOff ? 'text-rose-800' : 'text-gray-700' }}">{{ $label }}</div>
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
                                    @elseif(!$dayOff && in_array($record?->status, ['izin', 'sakit', 'alpha'], true))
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

    @include('attendance.daily.commemorations')

    @if($user->role === 'admin')
        <details class="group mt-5 rounded-xl border border-red-200 bg-white" @if(session('holiday_message') || $errors->hasAny(['date', 'name'])) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-xl bg-red-50 px-4 py-3 font-semibold text-red-900 [&::-webkit-details-marker]:hidden">
                <span class="flex items-center gap-2">
                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    Atur libur
                </span>
                <i class="fa-solid fa-chevron-down text-xs group-open:rotate-180" aria-hidden="true"></i>
            </summary>

            <div id="kelola-hari-libur" class="scroll-mt-24 space-y-5 p-4" tabindex="-1">
                @if(session('holiday_message'))
                    <p role="status" class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('holiday_message') }}</p>
                @endif

                {{-- AWAL Form tambah atau ubah hari libur --}}
                <form method="POST" action="{{ route('attendance.holidays.store') }}"
                    class="grid gap-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto] sm:items-start">
                    @csrf
                    <div class="min-w-0">
                        <label for="holiday-date" class="mb-1 block text-sm font-semibold text-slate-700">Tanggal</label>
                        <input id="holiday-date" type="date" name="date" value="{{ old('date') }}" min="1900-01-01" max="9998-12-31"
                            required class="block min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-700">
                        @error('date') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="min-w-0">
                        <label for="holiday-name" class="mb-1 block text-sm font-semibold text-slate-700">Nama hari libur</label>
                        <input id="holiday-name" type="text" name="name" value="{{ old('name') }}" maxlength="255"
                            required class="block min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-700">
                        @error('name') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="app-action min-h-10 sm:mt-6">Simpan libur</button>
                </form>
                {{-- AKHIR Form tambah atau ubah hari libur --}}

                <div class="overflow-hidden rounded-lg border border-slate-200">
                    <table class="w-full text-left text-sm">
                        <caption class="border-b border-red-200 bg-red-50 px-3 py-3 text-left font-bold text-red-900">
                            Daftar hari libur · {{ $calendarStart->locale('id')->translatedFormat('F Y') }}
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col" class="px-3 py-2">Tanggal</th>
                                <th scope="col" class="px-3 py-2">Nama hari libur</th>
                                <th scope="col" class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($holidays as $date => $holiday)
                                <tr>
                                    <td class="px-3 py-2 font-semibold text-slate-800">
                                        <time datetime="{{ $date }}">{{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d M Y') }}</time>
                                    </td>
                                    <td class="px-3 py-2 text-slate-700 [overflow-wrap:anywhere]">{{ $holiday }}</td>
                                    <td class="px-3 py-2 text-right">
                                        {{-- AWAL Form hapus hari libur --}}
                                        <form method="POST" action="{{ route('attendance.holidays.destroy', ['date' => $date]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 font-semibold text-rose-700 hover:bg-rose-50"
                                                aria-label="Hapus libur {{ $holiday }}, {{ $date }}">Hapus</button>
                                        </form>
                                        {{-- AKHIR Form hapus hari libur --}}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-3 py-6 text-center text-slate-600">Belum ada hari libur yang terdaftar pada bulan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </details>
    @endif
</section>
