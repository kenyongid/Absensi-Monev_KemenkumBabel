<x-layout-app :title="$title">
    <main class="mx-auto max-w-md px-4 py-12">
        <form method="POST" action="{{ route('login.verify.submit') }}" class="space-y-4 rounded-xl border bg-white p-6">
            @csrf
            <h1 class="text-xl font-bold">Verifikasi masuk</h1>
            <p class="text-sm text-slate-700">Masukkan kode enam digit yang dikirim ke email akun. Kode berlaku lima menit.</p>
            <label for="code" class="block font-semibold">Kode verifikasi</label>
            <input id="code" name="code" required inputmode="numeric" autocomplete="one-time-code"
                pattern="[0-9]{6}" maxlength="6" class="w-full rounded-lg border px-3 py-2">
            @error('code') <p role="alert" class="text-sm text-rose-800">{{ $message }}</p> @enderror
            <div class="flex flex-wrap gap-2">
                <button class="app-action">Verifikasi</button>
                <a href="{{ route('login') }}" class="app-action app-action-secondary">Kembali</a>
            </div>
        </form>
    </main>
</x-layout-app>
