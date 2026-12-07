{{-- AWAL Kolom jadwal reguler dan petunjuk jam WIB --}}
<fieldset class="space-y-3 rounded-xl border border-slate-200 p-4">
    <legend class="px-1 text-sm font-bold text-slate-900">Jadwal presensi reguler (WIB)</legend>
    <p class="text-sm text-slate-600">Isi jam secara berurutan. Satpam mengikuti jam shift masing-masing.</p>

    <div class="grid gap-3 sm:grid-cols-3">
        @foreach([
            'check_in_start' => ['Jam buka absen masuk', 'Sebelum jam ini, absen masuk belum bisa dikirim.'],
            'check_in_end' => ['Batas masuk tepat waktu', 'Setelah batas ini, absen masuk tetap bisa dikirim dan tercatat terlambat.'],
            'check_out_start' => ['Jam buka absen pulang', 'Mulai jam ini, pegawai bisa absen pulang setelah melengkapi Monev yang diwajibkan.'],
        ] as $field => [$label, $help])
            <div class="min-w-0">
                <label for="{{ $field }}" class="mb-1 block text-sm font-semibold text-slate-800">{{ $label }}</label>
                <input type="time" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $office->{$field}) }}"
                    aria-describedby="{{ $field }}-help @error($field) {{ $field }}-error @enderror"
                    @error($field) aria-invalid="true" @enderror
                    required class="block min-h-11 w-full min-w-0 rounded-lg border border-slate-300 px-2 text-base">
                <p id="{{ $field }}-help" class="mt-1 text-xs leading-relaxed text-slate-600">{{ $help }}</p>
                @error($field) <p id="{{ $field }}-error" class="mt-1 text-xs font-semibold text-rose-800">{{ $message }}</p> @enderror
            </div>
        @endforeach
    </div>

    <p class="rounded-lg bg-blue-50 px-3 py-2 text-xs leading-relaxed text-blue-900">
        Contoh 06.00 / 08.30 / 16.00. Absen masuk tersedia sejak 06.00, lewat 08.30 dihitung terlambat, dan absen pulang tersedia mulai 16.00 setelah syarat Monev terpenuhi.
    </p>
</fieldset>
{{-- AKHIR Kolom jadwal reguler dan petunjuk jam WIB --}}
