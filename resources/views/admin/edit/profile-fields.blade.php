@php
    $control = 'min-h-11 w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 focus:border-blue-700 focus:ring-1 focus:ring-blue-700 sm:text-sm';
    $fields = [
        'name' => ['Nama lengkap', 'text', $employee->user?->name, true],
        ...($employee->user_id ? ['username' => ['Username', 'text', $employee->user?->username, true]] : []),
        'work_email' => ['Email akun', 'email', $employee->user?->email ?? $employee->work_email, (bool) $employee->user_id],
        'nik' => ['NIK', 'text', $employee->nik, false],
        'phone_number' => ['Nomor HP', 'tel', $employee->phone_number, false],
        'birth_date' => ['Tanggal lahir', 'date', $employee->birth_date, false],
        'join_date' => ['Tanggal masuk', 'date', $employee->join_date, false],
        'education' => ['Pendidikan terakhir', 'text', $employee->education, false],
        'telegram_link' => ['Tautan Telegram', 'text', $employee->telegram_link, false],
    ];
    $selects = [
        'role_id' => ['Divisi / jabatan', $employee->role_id, $roles->pluck('name', 'id'), 'Belum ditetapkan'],
        'system_role' => ['Hak akses sistem', $employee->user?->role, [
            'user' => 'Pegawai Non-ASN', 'supervisor' => 'Kabag / Supervisor',
            'outsourcing' => 'Outsourcing', 'admin' => 'Administrator',
        ], null],
        'status' => ['Status Pegawai', $employee->outsourcing_company_id ? \App\Models\Employee::OUTSOURCING_STATUS : $employee->status, array_combine($statuses, $statuses), 'Pilih status'],
    ];
@endphp

<section aria-labelledby="employee-data-title">
    <h2 id="employee-data-title" class="mb-3 font-bold text-slate-900">Data pegawai</h2>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        @foreach($fields as $name => [$label, $type, $value, $required])
            <div class="min-w-0">
                <label for="{{ $name }}" class="mb-1 block text-sm font-semibold text-slate-700">{{ $label }}</label>
                <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
                    class="{{ $control }}" @required($required)>
                @if($name === 'work_email' && $employee->user_id)
                    <p class="mt-1 text-xs text-slate-600">Email ini digunakan untuk OTP dan reset kata sandi.</p>
                @endif
                @error($name) <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        @endforeach
        <div class="min-w-0 sm:col-span-2">
            <label for="address" class="mb-1 block text-sm font-semibold text-slate-700">Alamat</label>
            <textarea id="address" name="address" rows="2" class="{{ $control }}">{{ old('address', $employee->address) }}</textarea>
            @error('address') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
    </div>
</section>

<section aria-labelledby="employee-access-title" class="border-t border-slate-200 pt-5">
    <h2 id="employee-access-title" class="mb-3 font-bold text-slate-900">Jabatan dan akses</h2>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        @foreach($selects as $name => [$label, $value, $options, $emptyLabel])
            <div class="min-w-0">
                <label for="{{ $name }}" class="mb-1 block text-sm font-semibold text-slate-700">{{ $label }}</label>
                <select id="{{ $name }}" name="{{ $name }}" class="{{ $control }}">
                    @if($emptyLabel !== null) <option value="">{{ $emptyLabel }}</option> @endif
                    @foreach($options as $key => $option)
                        <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $option }}</option>
                    @endforeach
                </select>
                @error($name) <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        @endforeach
        @include('admin.outsourcing-company-field')
    </div>
</section>
