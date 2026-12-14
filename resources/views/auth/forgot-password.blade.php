<x-layouts.auth :title="$title">
        <h1 id="auth-title">Lupa kata sandi</h1>
        <p class="login-description">Masukkan email yang terdaftar di akun SIJARIN Anda.</p>
        {{-- AWAL Form permintaan tautan reset kata sandi --}}
        <form method="POST" action="{{ route('password.email') }}" data-submit-message="Mengirim tautan reset…">
            @csrf
            @if(session('status'))
                <p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
            @endif
            @error('email') <p class="text-sm text-rose-800" role="alert">{{ $message }}</p> @enderror
            <label for="email" class="block font-semibold">Alamat email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required
                class="w-full rounded-lg border px-3 py-2">
            <div class="login-actions">
                <button class="app-action">Kirim tautan reset</button>
                <a href="{{ route('login') }}" class="app-action app-action-secondary">Kembali</a>
            </div>
        </form>
        {{-- AKHIR Form permintaan tautan reset kata sandi --}}
</x-layouts.auth>
