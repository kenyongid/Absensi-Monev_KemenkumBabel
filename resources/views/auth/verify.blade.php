<x-layouts.auth :title="$title" :compact="true">
        <h1 id="auth-title">Verifikasi masuk admin</h1>
        <p class="login-description">Masukkan kode enam digit yang dikirim ke email akun. Kode berlaku lima menit.</p>
        {{-- AWAL Form verifikasi kode OTP --}}
        <form method="POST" action="{{ route('login.verify.submit') }}" data-submit-message="Memverifikasi kode…">
            @csrf
            <label for="code" class="block font-semibold">Kode verifikasi</label>
            <input id="code" name="code" required inputmode="numeric" autocomplete="one-time-code"
                pattern="[0-9]{6}" maxlength="6" class="login-code" @if($errors->has('code')) aria-invalid="true" @endif>
            @error('code') <p role="alert" class="text-sm text-rose-800" data-login-failure>{{ $message }}</p> @enderror
            <div class="login-actions">
                <button class="app-action min-h-11">Verifikasi</button>
                <a href="{{ route('login') }}" class="app-action app-action-secondary">Kembali</a>
            </div>
        </form>
        {{-- AKHIR Form verifikasi kode OTP --}}
</x-layouts.auth>
