@if($announcedCommemorations->isNotEmpty() || $user->role === 'admin')
    <section class="mb-6 rounded-xl border border-yellow-300 bg-yellow-50 p-4 md:p-6" aria-labelledby="commemorations-title" @if($user->role !== 'admin') data-calendar-pins @endif>
        <h2 id="commemorations-title" class="text-lg font-bold text-yellow-950">Peringatan bulan ini</h2>
        @if($announcedCommemorations->isNotEmpty())
            <div class="calendar-notes overflow-x-auto">
                <table @class(['calendar-notes-table', 'calendar-notes-with-actions' => $user->role === 'admin']) aria-labelledby="commemorations-title">
                    <thead><tr>
                        <th scope="col" class="calendar-note-date">Tanggal</th>
                        <th scope="col">Hari peringatan</th>
                        @if($user->role === 'admin') <th scope="col" class="calendar-note-actions-cell">Aksi</th> @endif
                    </tr></thead>
                    <tbody>
                    @foreach($announcedCommemorations as $date => $events)
                        @foreach($events as $event)
                            <tr data-calendar-pin-date="{{ $date }}">
                                <td class="calendar-note-date">
                                    <time datetime="{{ $date }}" class="font-semibold text-yellow-950">{{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d M') }}</time>
                                </td>
                                <td class="text-slate-800">{{ $event->name }}</td>
                                @if($user->role === 'admin')
                                    <td class="calendar-note-actions-cell"><div class="calendar-note-actions">
                                    <a class="app-action app-action-secondary" href="{{ route('attendance.index', ['calendar_month' => $calendarStart->format('Y-m'), 'edit_commemoration' => $event->id]) }}#atur-hari-peringatan">Ubah</a>
                                    {{-- AWAL Form hapus hari peringatan --}}
                                    <form method="POST" action="{{ route('attendance.commemorations.destroy', $event->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="calendar_month" value="{{ $calendarStart->format('Y-m') }}">
                                        <button type="submit" class="app-action app-action-danger"
                                            aria-label="Hapus {{ $event->name }}"
                                            onclick="return confirm('Hapus hari peringatan ini dari kalender?')">Hapus</button>
                                    </form>
                                    {{-- AKHIR Form hapus hari peringatan --}}
                                    </div></td>
                                @endif
                            </tr>
                        @endforeach
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mt-2 text-sm text-slate-600">Belum ada hari peringatan pada bulan ini.</p>
        @endif

        @if($user->role === 'admin')
            @php($editingCommemoration = $commemorations->collapse()->firstWhere('id', request()->integer('edit_commemoration')))
            <details id="atur-hari-peringatan" class="mt-4 scroll-mt-24 rounded-xl border border-yellow-300 bg-white" @if($editingCommemoration || session('commemoration_message') || $errors->commemoration->any()) open @endif>
                <summary class="cursor-pointer rounded-xl bg-yellow-50 px-4 py-3 font-semibold text-yellow-950">Atur hari peringatan</summary>
                <div class="p-4">
                    @if(session('commemoration_message'))
                        <p role="status" class="mb-3 text-sm text-emerald-800">{{ session('commemoration_message') }}</p>
                    @endif
                    {{-- AWAL Form tambah hari peringatan --}}
                    <form method="POST" action="{{ route('attendance.commemorations.store') }}" class="grid gap-3 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="calendar_month" value="{{ $calendarStart->format('Y-m') }}">
                        @if($editingCommemoration)
                            <input type="hidden" name="commemoration_id" value="{{ $editingCommemoration->id }}">
                        @endif
                        <label class="min-w-0 text-sm font-semibold">
                            Tanggal
                            <input type="date" name="commemoration_date" value="{{ old('commemoration_date', $editingCommemoration?->date) }}" min="1900-01-01" max="9998-12-31"
                                class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 px-3" required>
                            @error('commemoration_date', 'commemoration') <span class="text-rose-800">{{ $message }}</span> @enderror
                        </label>
                        <label class="min-w-0 text-sm font-semibold">
                            Nama peringatan
                            <input type="text" name="commemoration_name" value="{{ old('commemoration_name', $editingCommemoration?->name) }}" maxlength="150"
                                class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 px-3" required>
                            @error('commemoration_name', 'commemoration') <span class="text-rose-800">{{ $message }}</span> @enderror
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="hidden" name="repeats_yearly" value="0">
                            <input type="checkbox" name="repeats_yearly" value="1" @checked(old('repeats_yearly', $editingCommemoration?->repeats_yearly))>
                            Ulangi setiap tahun
                        </label>
                        <div class="flex flex-wrap justify-end gap-2">
                            @if($editingCommemoration)
                                <a class="app-action app-action-secondary calendar-settings-save"
                                    href="{{ route('attendance.index', ['calendar_month' => $calendarStart->format('Y-m')]) }}#atur-hari-peringatan">Batal ubah</a>
                            @endif
                            <button type="submit" class="app-action calendar-settings-save">{{ $editingCommemoration ? 'Simpan perubahan' : 'Simpan peringatan' }}</button>
                        </div>
                    </form>
                    {{-- AKHIR Form tambah hari peringatan --}}
                </div>
            </details>
        @endif
    </section>
@endif
