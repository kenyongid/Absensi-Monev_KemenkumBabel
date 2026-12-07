@php
    $outsourcingStatus = \App\Models\Employee::OUTSOURCING_STATUS;
    $selectedStatus = old('status', !empty($employee?->outsourcing_company_id) ? $outsourcingStatus : ($employee->status ?? ''));
    $selectedSystemRole = old('system_role', $employee->user->role ?? 'user');
    $showCompany = $selectedStatus === $outsourcingStatus || $selectedSystemRole === 'outsourcing';
@endphp

<div class="min-w-0" data-outsourcing-company data-outsourcing-status="{{ $outsourcingStatus }}" @if(!$showCompany) hidden @endif>
    <label for="outsourcing_company" class="mb-1 block text-sm font-semibold text-slate-700">Perusahaan Outsourcing</label>
    <input id="outsourcing_company" name="outsourcing_company" list="outsourcing-companies" maxlength="120"
        value="{{ old('outsourcing_company', $employee->outsourcingCompany?->name ?? '') }}"
        @required($showCompany) @disabled(!$showCompany)
        class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
    <datalist id="outsourcing-companies">
        @foreach($outsourcingCompanies as $company)
            <option value="{{ $company }}"></option>
        @endforeach
    </datalist>
    <p class="mt-1 text-xs text-slate-600">Wajib diisi untuk status pegawai atau hak akses pemantau Outsourcing. Pilih perusahaan yang sama untuk keduanya, atau ketik nama perusahaan baru.</p>
    @error('outsourcing_company') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
</div>
