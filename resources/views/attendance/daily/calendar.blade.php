<section id="kalender" aria-labelledby="kalender-title" class="bg-white border rounded-xl p-4 md:p-6 shadow-sm mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 id="kalender-title" class="text-lg font-bold text-gray-800">Kalender Absensi</h2>
            <p class="text-sm text-gray-600">Presensi hanya dapat dikirim pada hari berjalan, pukul 00.00–23.59 WIB, sesuai jam pulang atau jadwal shift.</p>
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
                                    $label = match ($daySchedule) {
                                        'nasional' => $holidays->get($date),
                                        'libur' => 'Libur kerja',
                                        'wfa' => $securityShifts ? 'Shift Satpam' : 'WFA',
                                        default => $securityShifts ? 'Shift Satpam' : 'Masuk kantor',
                                    };
                                @endphp
                                <td class="border align-top p-2 {{ $date === $todayDate ? 'bg-blue-50' : ($dayOff ? 'bg-rose-50' : '') }}">
                                    <time datetime="{{ $date }}" class="font-semibold" @if($date === $todayDate) aria-current="date" @endif>{{ $day->day }}</time>
                                    <div class="{{ $dayOff ? 'text-rose-800' : 'text-gray-700' }}">{{ $label }}</div>
                                    @if($record?->check_in_time)
                                        <p class="text-emerald-700">Masuk {{ substr($record->check_in_time, 0, 5) }}</p>
                                        @if($record->check_out_time)
                                            <p class="text-emerald-700">Pulang {{ substr($record->check_out_time, 0, 5) }}</p>
                                        @endif
                                    @elseif(!$dayOff && in_array($record?->status, ['izin', 'sakit', 'alpha'], true))
                                        <p class="text-gray-600">{{ $record->status === 'alpha' ? 'Tidak Masuk' : ucfirst($record->status) }}</p>
                                    @endif
                                    @if($date === $todayDate && !$attendanceClosed)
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

    @if($user->role === 'admin')
        <details id="kelola-hari-libur" class="mt-4 rounded-lg border p-3" @if(session('holiday_message') || $errors->hasAny(['date', 'name'])) open @endif>
            <summary class="cursor-pointer font-semibold">Kelola Hari Libur</summary>
            <p class="mt-2 text-sm text-gray-600">Hari libur yang disimpan tampil untuk pegawai di kalender dan pengumuman libur.</p>
            @if(session('holiday_message'))
                <p role="status" class="mt-2 text-sm text-emerald-700">{{ session('holiday_message') }}</p>
            @endif
            <form method="POST" action="{{ route('attendance.holidays.store') }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                <label class="text-sm">Tanggal
                    <input type="date" name="date" value="{{ old('date') }}" required class="block rounded border-gray-300">
                </label>
                <label class="text-sm">Nama hari libur
                    <input type="text" name="name" value="{{ old('name') }}" maxlength="255" required class="block rounded border-gray-300">
                </label>
                <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white">Simpan</button>
            </form>
            @error('date') <p class="text-sm text-rose-700">{{ $message }}</p> @enderror
            @error('name') <p class="text-sm text-rose-700">{{ $message }}</p> @enderror
            @if($holidays->isNotEmpty())
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach($holidays as $date => $holiday)
                        <li class="flex flex-wrap items-center gap-3">
                            <span>{{ $date }} · {{ $holiday }}</span>
                            <form method="POST" action="{{ route('attendance.holidays.destroy', ['date' => $date]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-700 underline" aria-label="Hapus libur {{ $holiday }}, {{ $date }}">Hapus</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </details>
    @endif
</section>
