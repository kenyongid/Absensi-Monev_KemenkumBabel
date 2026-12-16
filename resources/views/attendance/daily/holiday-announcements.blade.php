{{-- AWAL Catatan hari libur mendatang --}}
@if($upcomingHolidays->isNotEmpty() || $user->role === 'admin')
    <section aria-labelledby="pengumuman-libur-title" class="mb-6 rounded-xl border border-neutral-800 bg-neutral-900 p-4 md:p-6" @if($user->role !== 'admin') data-calendar-pins @endif>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="pengumuman-libur-title" class="text-lg font-bold text-white">Pengumuman Hari Libur</h2>
        </div>
        <div class="calendar-notes overflow-x-auto">
            <table @class(['calendar-notes-table', 'calendar-notes-with-actions' => $user->role === 'admin']) aria-labelledby="pengumuman-libur-title">
                <thead><tr>
                    <th scope="col" class="calendar-note-date">Tanggal</th>
                    <th scope="col">Hari libur</th>
                    @if($user->role === 'admin') <th scope="col" class="calendar-note-actions-cell">Aksi</th> @endif
                </tr></thead>
                <tbody>
                    @forelse($upcomingHolidays as $date => $holiday)
                        <tr data-calendar-pin-date="{{ $date }}">
                            <td class="calendar-note-date text-neutral-950">
                                <time datetime="{{ $date }}">{{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d M Y') }}</time>
                            </td>
                            <td class="text-slate-800">
                                {{ $holiday }}
                                @if($date === $todayDate)
                                    <span class="inline-block rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-semibold text-white">Hari ini</span>
                                @endif
                            </td>
                            @if($user->role === 'admin')
                                <td class="calendar-note-actions-cell">
                                    <div class="calendar-note-actions">
                                        <a class="app-action app-action-secondary" href="{{ route('attendance.index', ['calendar_month' => substr($date, 0, 7), 'edit_holiday' => $date]) }}#kelola-hari-libur">Ubah</a>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $user->role === 'admin' ? 3 : 2 }}" class="text-slate-600">Belum ada hari libur mendatang yang terdaftar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($user->role === 'admin')
            @php($editingHolidayDate = request()->string('edit_holiday')->toString())
            @php($editingHoliday = $holidays->get($editingHolidayDate))
            <details id="kelola-hari-libur" class="group mt-4 scroll-mt-24 rounded-xl border border-neutral-300 bg-white" @if($editingHoliday !== null || session('holiday_message') || $errors->hasAny(['date', 'name', 'original_holiday_date'])) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-xl bg-neutral-100 px-4 py-3 font-semibold text-neutral-950 [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                        Atur libur
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs group-open:rotate-180" aria-hidden="true"></i>
                </summary>

                <div class="space-y-5 p-4">
                    @if(session('holiday_message'))
                        <p role="status" class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('holiday_message') }}</p>
                    @endif

                    {{-- AWAL Form tambah atau ubah hari libur --}}
                    <form method="POST" action="{{ route('attendance.holidays.store') }}"
                        class="grid gap-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto] sm:items-start">
                        @csrf
                        @if($editingHoliday !== null)
                            <input type="hidden" name="original_holiday_date" value="{{ $editingHolidayDate }}">
                        @endif
                        <div class="min-w-0">
                            <label for="holiday-date" class="mb-1 block text-sm font-semibold text-slate-700">Tanggal</label>
                            <input id="holiday-date" type="date" name="date" value="{{ old('date', $editingHoliday !== null ? $editingHolidayDate : '') }}" min="1900-01-01" max="9998-12-31"
                                required class="block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-700">
                            @error('date') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="min-w-0">
                            <label for="holiday-name" class="mb-1 block text-sm font-semibold text-slate-700">Nama hari libur</label>
                            <input id="holiday-name" type="text" name="name" value="{{ old('name', $editingHoliday) }}" maxlength="255"
                                required class="block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-blue-700">
                            @error('name') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="app-action calendar-settings-save sm:mt-6">{{ $editingHoliday !== null ? 'Simpan perubahan' : 'Simpan libur' }}</button>
                        @if($editingHoliday !== null)
                            <a class="app-action app-action-secondary calendar-settings-save sm:col-span-3 sm:justify-self-start"
                                href="{{ route('attendance.index', ['calendar_month' => $calendarStart->format('Y-m')]) }}#kelola-hari-libur">Batal ubah</a>
                        @endif
                    </form>
                    {{-- AKHIR Form tambah atau ubah hari libur --}}

                    <div class="calendar-notes overflow-x-auto">
                        <table class="calendar-notes-table calendar-notes-with-actions">
                            <caption class="text-neutral-950">
                                Daftar hari libur · {{ $calendarStart->locale('id')->translatedFormat('F Y') }}
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="calendar-note-date">Tanggal</th>
                                    <th scope="col">Nama hari libur</th>
                                    <th scope="col" class="calendar-note-actions-cell">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($holidays as $date => $holiday)
                                    <tr>
                                        <td class="calendar-note-date text-slate-800">
                                            <time datetime="{{ $date }}">{{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d M') }}</time>
                                        </td>
                                        <td class="text-slate-700">{{ $holiday }}</td>
                                        <td class="calendar-note-actions-cell"><div class="calendar-note-actions">
                                            <a class="app-action app-action-secondary" href="{{ route('attendance.index', ['calendar_month' => $calendarStart->format('Y-m'), 'edit_holiday' => $date]) }}#kelola-hari-libur">Ubah</a>
                                            {{-- AWAL Form hapus hari libur --}}
                                            <form method="POST" action="{{ route('attendance.holidays.destroy', ['date' => $date]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="app-action app-action-danger" onclick="return confirm('Hapus hari libur ini dari kalender?')"
                                                    aria-label="Hapus libur {{ $holiday }}, {{ $date }}">Hapus</button>
                                            </form>
                                            {{-- AKHIR Form hapus hari libur --}}
                                        </div></td>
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
@endif
{{-- AKHIR Catatan hari libur mendatang --}}
