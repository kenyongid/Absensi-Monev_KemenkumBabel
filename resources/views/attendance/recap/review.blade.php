<details class="mx-auto mt-2 min-w-40 text-left text-xs">
    <summary class="cursor-pointer font-semibold text-blue-800">
        {{ match ($record->review_status) {
            'needs_review' => 'Perlu ditinjau',
            'reviewed' => 'Sudah ditinjau',
            default => 'Tinjau presensi',
        } }}
    </summary>
    <p class="mt-2 text-slate-600">
        Jarak masuk {{ $record->check_in_distance === null ? '—' : $record->check_in_distance . ' m' }} ·
        Jarak pulang {{ $record->check_out_distance === null ? '—' : $record->check_out_distance . ' m' }}
    </p>
    {{-- AWAL Form tinjauan presensi --}}
    <form class="mt-2 space-y-2" method="POST" action="{{ route('attendance.review', $record) }}">
        @csrf
        @method('PATCH')
        <label class="block">
            Status tinjauan
            <select name="review_status" class="mt-1 block w-full rounded border px-2 py-1">
                <option value="needs_review">Perlu ditinjau</option>
                <option value="reviewed" @selected($record->review_status === 'reviewed')>Sudah ditinjau</option>
            </select>
        </label>
        <label class="block">
            Catatan tinjauan
            <textarea name="review_note" rows="2" maxlength="500" required
                class="mt-1 block w-full rounded border px-2 py-1">{{ $record->review_note }}</textarea>
        </label>
        <button type="submit" class="app-action">Simpan</button>
    </form>
    {{-- AKHIR Form tinjauan presensi --}}
</details>
