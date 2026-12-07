<x-layouts.layout :title="$title" :active="$active">
    @php
        $employee = $user->employee;
        $fields = [
            'name' => ['Nama lengkap', 'text', 255, $user->name],
            'work_email' => ['Email kantor', 'email', 255, $employee?->work_email],
            'phone_number' => ['Nomor HP', 'tel', 15, $employee?->phone_number],
            'birth_date' => ['Tanggal lahir', 'date', null, $employee?->birth_date],
            'education' => ['Pendidikan terakhir', 'text', 255, $employee?->education],
            'telegram_link' => ['Telegram', 'text', 255, $employee?->telegram_link],
        ];
    @endphp

    <section class="max-w-5xl mx-auto py-4">
        {{-- AWAL Form ubah profil pegawai --}}
        <form action="{{ route('users.profile.update') }}" method="POST" enctype="multipart/form-data"
            class="bg-white rounded-2xl border border-blue-200 p-4 sm:p-6 shadow-sm">
            @csrf
            @method('PUT')

            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold text-gray-900">Profil Saya</h1>
                <a href="{{ route($user->canMonitorAttendance() ? 'dashboard' : 'attendance.index') }}"
                    class="app-action app-action-secondary gap-2">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Kembali
                </a>
            </div>
            @if(session('profile_saved'))
                <p role="status" class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">
                    {{ session('profile_saved') }}
                </p>
            @endif
            @if($errors->any())
                <p role="alert" class="mt-3 text-sm text-red-700">Profil belum tersimpan. {{ $errors->first() }}</p>
            @endif

            <div class="mt-5 flex flex-wrap items-center gap-4">
                <img id="profile-photo-preview"
                    src="{{ $employee?->photo ? route('photo.preview', ['path' => $employee->photo]) : asset('blank_profile.png') }}"
                    alt="Pratinjau foto profil" width="96" height="96"
                    class="w-24 h-24 rounded-full border border-blue-200 object-cover">
                <div class="min-w-0">
                    <label for="profile-photo" class="block font-semibold text-sm">Foto profil</label>
                    <input id="profile-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                        aria-describedby="profile-photo-help" class="block w-full mt-1 text-sm">
                    <p id="profile-photo-help" class="text-xs text-gray-600 mt-1">JPG, PNG, atau WebP hingga 5 MB.</p>
                    @error('photo')
                        <p class="text-xs text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl border border-blue-200 p-4">
                <div>
                    <dt class="text-xs text-gray-600">Username</dt>
                    <dd class="text-sm font-semibold">{{ $user->username }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">Akses akun</dt>
                    <dd class="text-sm font-semibold">{{ ['admin' => 'Administrator', 'supervisor' => 'Kabag / Supervisor', 'outsourcing' => 'Outsourcing', 'user' => 'Pengguna'][$user->role] ?? $user->role }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-600">Divisi / jabatan</dt>
                    <dd class="text-sm font-semibold">{{ $employee?->role?->name ?? 'Belum ditetapkan' }}</dd>
                </div>
            </dl>

            <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($fields as $name => [$label, $type, $maxLength, $value])
                    <div>
                        <label class="block text-sm font-semibold mb-1" for="profile-{{ $name }}">{{ $label }}</label>
                        <input class="w-full min-w-0 rounded-xl border border-blue-200 px-3 py-2 text-sm"
                            id="profile-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
                            @if($maxLength) maxlength="{{ $maxLength }}" @endif
                            @required($name === 'name')>
                        @error($name)
                            <p class="text-xs text-red-700 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold mb-1" for="profile-address">Alamat</label>
                    <textarea class="w-full rounded-xl border border-blue-200 px-3 py-2 text-sm"
                        id="profile-address" name="address" maxlength="255" rows="2">{{ old('address', $employee?->address) }}</textarea>
                    @error('address')
                        <p class="text-xs text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold mb-1" for="profile-bio">Tentang saya</label>
                    <textarea class="w-full rounded-xl border border-blue-200 px-3 py-2 text-sm"
                        id="profile-bio" name="bio" maxlength="1000" rows="4">{{ old('bio', $employee?->bio) }}</textarea>
                    @error('bio')
                        <p class="text-xs text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="app-action mt-5">Simpan profil</button>
        </form>
        {{-- AKHIR Form ubah profil pegawai --}}

        @if(in_array($user->role, ['supervisor', 'user'], true))
            {{-- AWAL Form ganti kata sandi dari profil --}}
            <form action="{{ route('users.profile.password') }}" method="POST"
                class="mt-5 rounded-2xl border border-blue-200 bg-white p-4 shadow-sm sm:p-6" aria-labelledby="password-title">
                @csrf
                @method('PUT')
                <h2 id="password-title" class="text-lg font-bold text-gray-900">Ganti kata sandi</h2>
                @if(session('password_saved'))
                    <p role="status" class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                        {{ session('password_saved') }}
                    </p>
                @endif
                @if($errors->passwordUpdate->any())
                    <p role="alert" class="mt-3 text-sm text-red-700">{{ $errors->passwordUpdate->first() }}</p>
                @endif
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    @foreach([
                        'current_password' => ['Kata sandi saat ini', 'current-password'],
                        'password' => ['Kata sandi baru', 'new-password'],
                        'password_confirmation' => ['Konfirmasi kata sandi baru', 'new-password'],
                    ] as $name => [$label, $autocomplete])
                        <div class="min-w-0">
                            <label for="profile-{{ $name }}" class="mb-1 block text-sm font-semibold">{{ $label }}</label>
                            <input id="profile-{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}"
                                @if($name !== 'current_password') minlength="8" maxlength="72" @endif
                                required class="w-full rounded-xl border border-blue-200 px-3 py-2 text-sm">
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="app-action mt-4">Simpan kata sandi</button>
            </form>
            {{-- AKHIR Form ganti kata sandi dari profil --}}
        @endif
    </section>

    <script>
        (() => {
            const input = document.getElementById('profile-photo');
            const preview = document.getElementById('profile-photo-preview');
            const savedPhoto = preview.src;
            let previewUrl;

            input.addEventListener('change', () => {
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                const photo = input.files[0];
                previewUrl = photo ? URL.createObjectURL(photo) : null;
                preview.src = previewUrl ?? savedPhoto;
            });
        })();
    </script>
</x-layouts.layout>
