<x-layouts.layout :title="$title" :active="$active">
    <main class="mx-auto max-w-3xl">
        <div class="rounded-xl border border-gray-200 bg-white p-4 sm:p-8">
            {{-- AWAL Form tambah akun dan profil pegawai --}}
            <form action="{{ route('admin.store') }}" method="POST">
                @csrf
                <h1 class="font-semibold text-xl">Create New Account</h1>

                <div class="flex mt-10 w-full">

                    <div class="w-1/2 flex flex-col space-y-1">
                        <label for="name" class="primary-gray font-medium text-sm">Nama lengkap</label>
                        <input
                            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
                            type="text" id="name" name="name"
                            value="{{ old('name') }}" required>
                        @error('name')
                            <span class="text-red-600 text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Password Input -->
                    <div class="w-1/2 flex flex-col space-y-1">
                        <label for="password" class="primary-gray font-medium text-sm">Password</label>
                        <input
                            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
                            placeholder="Enter password" type="text" id="password" name="password" required>
                        @error('password')
                            <span class="text-red-600 text-xs">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="mt-3 flex flex-col gap-1">
                    <label for="username" class="text-sm font-semibold text-slate-700">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}"
                        autocomplete="off" autocapitalize="none" spellcheck="false" minlength="3" maxlength="40"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    @error('username') <p class="text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div class="flex mt-3 w-full">

                    <!-- Email Input -->
                    <div class="w-1/2 flex flex-col space-y-1">
                        <label for="email" class="primary-gray font-medium text-sm">Email Akun</label>
                        <input
                            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
                            placeholder="Enter email" type="email" id="email" name="email"
                            value="{{ old('email') }}" required>
                        @error('email')
                            <span class="text-red-600 text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Password Confirmation -->
                    <div class="w-1/2 flex flex-col space-y-1">
                        <label for="password_confirmation" class="primary-gray font-medium text-sm">Confirm
                            password</label>
                        <input
                            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
                            placeholder="Confirm password" type="text" id="password_confirmation"
                            name="password_confirmation" required>
                        @error('password_confirmation')
                            <span class="text-red-600 text-xs">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="flex mt-3 w-full">
                    <!-- Division / Posisi Jabatan (Termasuk Kabag (Kepala Bagian)) -->
                    <div class="w-1/2 flex flex-col space-y-1">
                        <label for="role_id" class="primary-gray font-medium text-sm">Divisi / Jabatan</label>
                        <select name="role_id" id="role_id"
                            class="w-[94%] primary-gray font-medium rounded-lg py-1.5 px-3 text-sm border border-gray-300 outline-none focus:ring-2 focus:ring-blue-400">
                            <option value="">Pilih Jabatan Pegawai</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('role_id')
                            <span class="text-red-600 text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Hak Akses Akun Sistem (Admin, Supervisor/Koordinator, Pegawai) -->
                    <div class="w-1/2 flex flex-col space-y-1">
                        <label for="system_role" class="primary-gray font-medium text-sm">Hak Akses Sistem</label>
                        <select name="system_role" id="system_role"
                            class="w-[94%] primary-gray font-medium rounded-lg py-1.5 px-3 text-sm border border-gray-300 outline-none focus:ring-2 focus:ring-blue-400"
                            required>
                            <option value="user" {{ old('system_role') == 'user' ? 'selected' : '' }}>Pegawai Non-ASN (Absensi & Pengajuan Cuti)</option>
                            <option value="supervisor" @selected(old('system_role') === 'supervisor')>Kabag / Supervisor (Pemantauan dan Persetujuan Izin)</option>
                            <option value="outsourcing" @selected(old('system_role') === 'outsourcing')>Outsourcing (Pemantauan Saja)</option>
                            <option value="admin" @selected(old('system_role') === 'admin')>Administrator (Pemantauan dan Pengelolaan)</option>
                        </select>
                        <span class="text-[11px] text-gray-500">Divisi / Jabatan boleh dikosongkan untuk akun Outsourcing.</span>
                        @error('system_role')
                            <span class="text-red-600 text-xs">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="status" class="mb-1 block text-sm font-semibold text-slate-700">Status Pegawai</label>
                        <select id="status" name="status" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">
                            <option value="">Pilih status</option>
                            @foreach(\App\Models\Employee::getStatuses() as $status)
                                <option value="{{ $status }}" @selected(old('status') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    @include('admin.outsourcing-company-field')
                </div>

                <div class="mt-9 mb-4 flex justify-center items-center gap-3">
                    <a href="{{ route('admin.index') }}" 
                        class="btn-colorful px-6 py-2.5 bg-gray-200 hover:bg-gray-300 active:shadow-inner text-gray-700 font-bold text-xs rounded-xl transition border border-gray-300">
                        Batal
                    </a>
                    <button type="submit" id="btnSaveSdm"
                        style="background-color: #2563eb; color: #ffffff !important; border: 2px solid #facc15;"
                        class="btn-colorful px-8 py-2.5 hover:bg-blue-700 active:shadow-inner text-white font-black text-sm rounded-xl shadow-lg hover:shadow-xl transition flex items-center gap-2 cursor-pointer">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        Simpan Akun SDM
                    </button>
                </div>
            </form>
            {{-- AKHIR Form tambah akun dan profil pegawai --}}
        </div>
    </main>
</x-layouts.layout>
