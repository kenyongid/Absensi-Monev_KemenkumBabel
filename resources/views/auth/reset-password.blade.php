<x-layouts.auth :title="$title">
        <h1 id="auth-title">Atur ulang kata sandi</h1>
        <p class="login-description">Gunakan minimal 12 karakter untuk kata sandi baru.</p>
        {{-- AWAL Form atur ulang kata sandi --}}
        <form method="POST" action="{{ route('password.update') }}" data-submit-message="Menyimpan kata sandi…">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @if($errors->any())
                <p class="text-sm text-rose-800" role="alert">{{ $errors->first() }}</p>
            @endif
            <label for="email" class="block font-semibold">Alamat email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required
                class="w-full rounded-lg border px-3 py-2">
            <label for="password" class="block font-semibold">Kata sandi baru</label>
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="12" required
                class="w-full rounded-lg border px-3 py-2">
            <label for="password_confirmation" class="block font-semibold">Konfirmasi kata sandi baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required
                class="w-full rounded-lg border px-3 py-2">
            <div class="login-actions">
                <button class="app-action">Simpan kata sandi</button>
                <a href="{{ route('password.request') }}" class="app-action app-action-secondary">Minta tautan baru</a>
            </div>
        </form>
        {{-- AKHIR Form atur ulang kata sandi --}}
</x-layouts.auth>
