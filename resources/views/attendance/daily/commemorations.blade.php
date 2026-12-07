@if($commemorations->isNotEmpty())
    <section class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4" aria-labelledby="commemorations-title">
        <h3 id="commemorations-title" class="font-semibold text-amber-950">Peringatan bulan ini</h3>
        <ul class="mt-2 divide-y divide-amber-200 text-sm">
            @foreach($commemorations as $date => $events)
                @foreach($events as $event)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <div class="min-w-0">
                            <time datetime="{{ $date }}" class="font-semibold text-amber-950">{{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d M') }}</time>
                            <span class="break-words text-slate-800">{{ $event->name }}</span>
                        </div>
                        @if($user->role === 'admin')
                            {{-- AWAL Form hapus hari peringatan --}}
                            <form method="POST" action="{{ route('attendance.commemorations.destroy', $event->id) }}">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="calendar_month" value="{{ $calendarStart->format('Y-m') }}">
                                <button type="submit" class="rounded-lg px-2 py-1 text-sm font-semibold text-rose-800"
                                    aria-label="Hapus {{ $event->name }}"
                                    onclick="return confirm('Hapus hari peringatan ini dari kalender?')">Hapus</button>
                            </form>
                            {{-- AKHIR Form hapus hari peringatan --}}
                        @endif
                    </li>
                @endforeach
            @endforeach
        </ul>
    </section>
@endif

@if($user->role === 'admin')
    <details class="mt-4 rounded-xl border border-amber-200" @if(session('commemoration_message') || $errors->commemoration->any()) open @endif>
        <summary class="cursor-pointer rounded-xl bg-amber-50 px-4 py-3 font-semibold text-amber-950">Atur hari peringatan</summary>
        <div class="p-4">
            @if(session('commemoration_message'))
                <p role="status" class="mb-3 text-sm text-emerald-800">{{ session('commemoration_message') }}</p>
            @endif
            {{-- AWAL Form tambah hari peringatan --}}
            <form method="POST" action="{{ route('attendance.commemorations.store') }}" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <label class="min-w-0 text-sm font-semibold">
                    Tanggal
                    <input type="date" name="commemoration_date" value="{{ old('commemoration_date') }}" min="1900-01-01" max="9998-12-31"
                        class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 px-3" required>
                    @error('commemoration_date', 'commemoration') <span class="text-rose-800">{{ $message }}</span> @enderror
                </label>
                <label class="min-w-0 text-sm font-semibold">
                    Nama peringatan
                    <input type="text" name="commemoration_name" value="{{ old('commemoration_name') }}" maxlength="150"
                        class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 px-3" required>
                    @error('commemoration_name', 'commemoration') <span class="text-rose-800">{{ $message }}</span> @enderror
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="repeats_yearly" value="1" @checked(old('repeats_yearly'))>
                    Ulangi setiap tahun
                </label>
                <button type="submit" class="app-action min-h-11 sm:justify-self-end">Simpan peringatan</button>
            </form>
            {{-- AKHIR Form tambah hari peringatan --}}
        </div>
    </details>
@endif
