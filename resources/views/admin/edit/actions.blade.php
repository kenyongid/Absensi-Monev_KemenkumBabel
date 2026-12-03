<div class="grid gap-2 border-t border-slate-200 pt-5 sm:flex sm:items-center sm:justify-end">
    <a href="{{ route('admin.index') }}" class="app-action app-action-secondary order-2 min-h-11 sm:order-1">Batal</a>
    <button type="submit" class="app-action order-1 min-h-11 gap-2 sm:order-2">
        <i class="fa-solid fa-check" aria-hidden="true"></i>
        Simpan perubahan
    </button>
</div>

@if($employee->user?->disabled_at)
    <button type="submit" name="reactivate" value="1" class="app-action app-action-secondary">Aktifkan kembali akun</button>
@elseif($employee->user && $employee->user->role !== 'admin')
<div class="border-t border-slate-200 pt-5">
    <button type="button" id="delete-employee" data-url="{{ route('admin.destroy', $employee->id, false) }}"
        data-name="{{ $employee->user?->name }}" data-return-url="{{ route('admin.index') }}"
        class="min-h-11 w-full rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-50 sm:w-auto">
        Nonaktifkan akun pegawai
    </button>
    <p id="employee-delete-feedback" class="mt-2 text-sm text-rose-700" role="status"></p>
</div>
@endif
