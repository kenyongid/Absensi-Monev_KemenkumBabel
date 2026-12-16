@if($user->role !== 'outsourcing' && ($announcedAgendas->isNotEmpty() || $user->role === 'admin'))
    <section class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4 md:p-6" aria-labelledby="agendas-title" @if($user->role !== 'admin') data-calendar-pins @endif>
        <h2 id="agendas-title" class="text-lg font-bold text-blue-950">Agenda Kanwil bulan ini</h2>
        @if($announcedAgendas->isNotEmpty())
            <div class="calendar-notes overflow-x-auto">
                <table @class(['calendar-notes-table', 'calendar-notes-with-actions' => $user->role === 'admin']) aria-labelledby="agendas-title">
                    <thead><tr>
                        <th scope="col" class="calendar-note-date">Tanggal</th>
                        <th scope="col">Agenda dan catatan</th>
                        @if($user->role === 'admin') <th scope="col" class="text-right">Aksi</th> @endif
                    </tr></thead>
                    <tbody>
                    @foreach($announcedAgendas as $agenda)
                        <tr id="agenda-{{ $agenda->date }}" class="scroll-mt-24" data-calendar-pin-date="{{ $agenda->date }}">
                            <td class="calendar-note-date text-blue-950">
                                <time datetime="{{ $agenda->date }}">{{ \Carbon\Carbon::parse($agenda->date)->locale('id')->translatedFormat('d M') }}</time>
                            </td>
                            <td>
                                <p class="font-semibold text-blue-950">{{ $agenda->title }}</p>
                                <p class="mt-1 whitespace-pre-line text-slate-700">{{ $agenda->note }}</p>
                            </td>
                            @if($user->role === 'admin')
                                <td class="calendar-note-actions-cell"><div class="calendar-note-actions">
                                    <a class="app-action app-action-secondary"
                                        href="{{ route('attendance.index', ['calendar_month' => $calendarStart->format('Y-m'), 'edit_agenda' => $agenda->date]) }}#atur-agenda-kanwil">
                                        Ubah catatan
                                    </a>
                                    {{-- AWAL Form hapus agenda Kanwil --}}
                                    <form method="POST" action="{{ route('attendance.agendas.destroy', $agenda->date) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-action app-action-danger"
                                            onclick="return confirm('Hapus agenda Kanwil ini?')">Hapus</button>
                                    </form>
                                    {{-- AKHIR Form hapus agenda Kanwil --}}
                                </div></td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mt-2 text-sm text-slate-600">Belum ada agenda Kanwil pada bulan ini.</p>
        @endif

        @if($user->role === 'admin')
            @php($editingAgenda = $agendas->get(request()->string('edit_agenda')->toString()))
            <details id="atur-agenda-kanwil" class="mt-4 scroll-mt-24 rounded-xl border border-blue-200 bg-white"
                @if($editingAgenda || session('agenda_message') || $errors->agenda->any()) open @endif>
                <summary class="cursor-pointer rounded-xl bg-blue-50 px-4 py-3 font-semibold text-blue-950">Atur agenda Kanwil</summary>
                <div class="p-4">
                    @if(session('agenda_message'))
                        <p role="status" class="mb-3 text-sm text-emerald-800">{{ session('agenda_message') }}</p>
                    @endif
                    {{-- AWAL Form tambah atau ubah agenda Kanwil --}}
                    <form method="POST" action="{{ route('attendance.agendas.store') }}" class="grid gap-3 sm:grid-cols-2">
                        @csrf
                        <label class="min-w-0 text-sm font-semibold">
                            Tanggal
                            <input type="date" name="agenda_date" value="{{ old('agenda_date', $editingAgenda?->date) }}"
                                min="1900-01-01" max="9998-12-31" required @readonly($editingAgenda)
                                class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 px-3">
                            @error('agenda_date', 'agenda') <span class="text-rose-800">{{ $message }}</span> @enderror
                        </label>
                        <label class="min-w-0 text-sm font-semibold">
                            Judul agenda
                            <input type="text" name="agenda_title" value="{{ old('agenda_title', $editingAgenda?->title) }}" maxlength="150"
                                class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 px-3" required>
                            @error('agenda_title', 'agenda') <span class="text-rose-800">{{ $message }}</span> @enderror
                        </label>
                        <label class="text-sm font-semibold sm:col-span-2">
                            Catatan untuk pegawai
                            <textarea name="agenda_note" rows="4" maxlength="2000" class="mt-1 block w-full rounded-lg border border-slate-300 p-3"
                                required>{{ old('agenda_note', $editingAgenda?->note) }}</textarea>
                            @error('agenda_note', 'agenda') <span class="text-rose-800">{{ $message }}</span> @enderror
                        </label>
                        <p class="text-xs text-slate-600">Satu agenda per tanggal. Menyimpan tanggal yang sama memperbarui catatannya.</p>
                        <button type="submit" class="app-action min-h-11 sm:justify-self-end">Simpan agenda</button>
                    </form>
                    {{-- AKHIR Form tambah atau ubah agenda Kanwil --}}
                </div>
            </details>
        @endif
    </section>
@endif
