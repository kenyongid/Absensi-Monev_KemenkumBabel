<div class="flex mt-10 w-full">
    {{-- Nama Pegawai --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="name" class="primary-gray font-medium text-sm">Nama Lengkap User</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none focus:ring-2 focus:ring-blue-400"
            placeholder="Enter full name" type="text" name="name" id="name"
            value="{{ old('name', $employee->user?->name) }}" required>
        @error('name')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>

    {{-- Work Email Input --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="work_email" class="primary-gray font-medium text-sm">Email Company</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none focus:ring-2 focus:ring-blue-400"
            placeholder="Enter email" type="email" name="work_email" id="work_email"
            value="{{ old('work_email', $employee->work_email) }}">
        @error('work_email')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="flex mt-3 w-full">
    {{-- Division / Posisi Jabatan (Termasuk Kabag (Kepala Bagian)) --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="role_id" class="primary-gray font-medium text-sm">Divisi / Jabatan</label>
        <select name="role_id" id="role_id"
            class="w-[94%] primary-gray font-medium rounded-lg py-1.5 px-3 text-sm border border-gray-200 outline-none focus:ring-2 focus:ring-blue-400">
            <option value="">Pilih Jabatan Pegawai</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" {{ old('role_id', $employee->role_id) == $role->id ? 'selected' : '' }}>
                    {{ $role->name }}
                </option>
            @endforeach
        </select>
        @error('role_id')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>

    {{-- Hak Akses Sistem --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="system_role" class="primary-gray font-medium text-sm">Hak Akses Sistem</label>
        <select name="system_role" id="system_role"
            class="w-[94%] primary-gray font-medium rounded-lg py-1.5 px-3 text-sm border border-gray-200 outline-none focus:ring-2 focus:ring-blue-400">
            <option value="user" {{ old('system_role', $employee->user?->role) == 'user' ? 'selected' : '' }}>Pegawai Non-ASN (Presensi & Izin)</option>
            <option value="supervisor" {{ old('system_role', $employee->user?->role) == 'supervisor' ? 'selected' : '' }}>Kabag / Supervisor (Dashboard, Presensi/Absen, Izin/Cuti, & Rekap)</option>
            <option value="admin" {{ old('system_role', $employee->user?->role) == 'admin' ? 'selected' : '' }}>Administrator Utama (Akses Penuh)</option>
        </select>
    </div>
</div>
<div class="flex mt-3 w-full">

    {{-- NIK Input --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="nik" class="primary-gray font-medium text-sm">NIK</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
            placeholder="Enter NIK" type="text" name="nik" id="nik"
            value="{{ old('nik', $employee->nik) }}">
        @error('nik')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>

    {{-- Telegram input --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="telegram_link" class="primary-gray font-medium text-sm">Link
            Telegram</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
            placeholder="Enter link telegram" type="text" name="telegram_link" id="telegram_link"
            value="{{ old('telegram_link', $employee->telegram_link) }}">
        @error('telegram_link')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>
</div>
<div class="flex mt-3 w-full">

    {{-- Status SDM Input --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="status" class="primary-gray font-medium text-sm">Status SDM</label>
        <select name="status" id="status"
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none">
            <option value="">Select status</option>
            @foreach (['Kontrak', 'Freelance', 'Tetap', 'Tenaga Ahli'] as $status)
                <option value="{{ $status }}"
                    {{ old('status', $employee->status) === $status ? 'selected' : '' }}>
                    {{ $status }}
                </option>
            @endforeach
        </select>
        @error('status')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>

    {{-- Address --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="address" class="primary-gray font-medium text-sm">Alamat</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
            placeholder="Enter address" type="text" name="address" id="address"
            value="{{ old('address', $employee->address) }}">
        @error('address')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>
</div>
<div class="flex mt-3 w-full">

    {{-- Phone Number Input --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="phone_number" class="primary-gray font-medium text-sm">No. HP</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
            placeholder="Enter no. hp" type="text" name="phone_number" id="phone_number"
            value="{{ old('phone_number', $employee->phone_number) }}">
        @error('phone_number')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>

    {{-- Birth Date --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="birth_date" class="primary-gray font-medium text-sm">Tanggal
            Lahir</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
            type="date" name="birth_date" id="birth_date"
            value="{{ old('birth_date', $employee->birth_date) }}">
        @error('birth_date')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>
</div>
<div class="flex mt-3 w-full">

    {{-- Join Date Input --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="join_date" class="primary-gray font-medium text-sm">Tanggal Masuk</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
            type="date" name="join_date" id="join_date"
            value="{{ old('join_date', $employee->join_date) }}">
        @error('join_date')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>

    {{-- Education terakhir --}}
    <div class="w-1/2 flex flex-col space-y-1">
        <label for="education" class="primary-gray font-medium text-sm">Pendidikan
            Terakhir</label>
        <input
            class="w-[94%] primary-gray font-medium rounded-lg py-1 px-2 text-sm border border-gray-200 outline-none"
            placeholder="Enter education" type="text" name="education" id="education"
            value="{{ old('education', $employee->education) }}">
        @error('education')
            <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
    </div>
</div>
