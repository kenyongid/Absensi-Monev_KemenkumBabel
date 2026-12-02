<x-layout-app :title="$title">
    <main class="mx-auto max-w-md px-4 py-12">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4 rounded-xl border bg-white p-6">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <h1 class="text-xl font-bold">Atur ulang kata sandi</h1>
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
            <div class="flex flex-wrap gap-2">
                <button class="app-action">Simpan kata sandi</button>
                <a href="{{ route('password.request') }}" class="app-action app-action-secondary">Minta tautan baru</a>
            </div>
        </form>
    </main>
</x-layout-app>
