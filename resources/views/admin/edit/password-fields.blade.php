<section aria-labelledby="employee-password-title" class="rounded-xl border border-blue-100 bg-blue-50 p-4">
    <h2 id="employee-password-title" class="font-bold text-blue-950">Ganti kata sandi</h2>
    <p class="mt-1 text-sm text-slate-700">Isi jika ingin mengatur ulang kata sandi pegawai. Gunakan minimal 8 karakter.</p>
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        @foreach(['password' => 'Kata sandi baru', 'password_confirmation' => 'Konfirmasi kata sandi'] as $field => $label)
            <div class="min-w-0">
                <label for="admin-{{ $field }}" class="mb-1 block text-sm font-semibold text-slate-700">{{ $label }}</label>
                <input id="admin-{{ $field }}" name="{{ $field }}" type="password" autocomplete="new-password"
                    minlength="8" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-base sm:text-sm">
                @error($field) <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        @endforeach
    </div>
    <div class="mt-3 grid gap-2 sm:flex sm:flex-wrap">
        <button type="button" id="show-employee-password" class="app-action app-action-secondary min-h-11" aria-pressed="false">Lihat kata sandi</button>
        <button type="button" id="generate-employee-password" class="app-action app-action-secondary min-h-11">Buat kata sandi acak</button>
        <button type="button" id="copy-employee-password" class="app-action app-action-secondary min-h-11">Salin kata sandi</button>
    </div>
    <p id="employee-password-feedback" class="mt-2 text-sm text-slate-700" role="status"></p>
</section>
