<x-layout-app :title="$title">
    <main class="mx-auto max-w-md px-4 py-12">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4 rounded-xl border bg-white p-6">
            @csrf
            <h1 class="text-xl font-bold">Lupa kata sandi</h1>
            <p class="text-sm text-slate-700">Masukkan email yang terdaftar di akun SAPA Anda.</p>
            @if(session('status'))
                <p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
            @endif
            @error('email') <p class="text-sm text-rose-800" role="alert">{{ $message }}</p> @enderror
            <label for="email" class="block font-semibold">Alamat email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required
                class="w-full rounded-lg border px-3 py-2">
            <div class="flex flex-wrap gap-2">
                <button class="app-action">Kirim tautan reset</button>
                <a href="{{ route('login') }}" class="app-action app-action-secondary">Kembali</a>
            </div>
        </form>
    </main>
</x-layout-app>
