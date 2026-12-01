{{-- Action Buttons: Simpan, Hapus Langsung & Batal --}}
<div class="mt-8 pt-5 border-t border-gray-200 flex flex-wrap justify-between items-center gap-3">
    <button type="button" onclick="confirmDeleteFromEdit({{ $employee->id }}, '{{ addslashes($employee->user?->name) }}')"
        style="background-color: #e11d48; color: #ffffff !important;"
        class="btn-colorful px-5 py-2.5 hover:opacity-90 active:shadow-inner text-white font-extrabold text-xs rounded-xl shadow-md transition flex items-center gap-1.5 cursor-pointer">
        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
        Hapus Akun Pengguna Ini
    </button>

    <div class="flex items-center gap-3">
        <a href="{{ route('admin.index') }}"
            class="btn-colorful px-5 py-2.5 bg-gray-100 hover:bg-gray-200 active:shadow-inner text-gray-700 font-bold text-xs rounded-xl transition shadow-sm border border-gray-300">
            Batal
        </a>
        <button type="submit"
            style="background-color: #2563eb; color: #ffffff !important; border: 2px solid #facc15;"
            class="btn-colorful px-8 py-2.5 hover:bg-blue-700 active:shadow-inner text-white font-black text-xs rounded-xl shadow-lg transition flex items-center gap-2 cursor-pointer">
            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
            Simpan Perubahan
        </button>
    </div>
</div>
