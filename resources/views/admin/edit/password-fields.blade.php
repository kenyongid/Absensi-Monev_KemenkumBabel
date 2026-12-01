{{-- Bagian Khusus Administrator: Ambil Data & Ubah Password User --}}
<div class="mt-6 pt-5 border-t border-gray-200">
    <div class="bg-blue-50 border-2 border-blue-200 rounded-2xl p-4 mb-4">
        <div class="flex items-center justify-between flex-wrap gap-2 mb-1">
            <div class="flex items-center gap-2">
                <span class="p-1 rounded-lg bg-blue-600 text-white">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                </span>
                <h3 class="text-xs font-black text-blue-950 uppercase tracking-wider">Ubah & Kelola Password Akun (Khusus Hak Akses Admin)</h3>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-200 text-blue-900">Admin Only</span>
        </div>
        <p class="text-xs text-blue-800 leading-relaxed">
            Password user tersimpan dalam enkripsi hash (Bcrypt). Anda dapat langsung mengganti password baru untuk user ini, atau menggunakan tombol instan di bawah:
        </p>
        <div class="flex flex-wrap items-center gap-2 mt-3">
            <button type="button" onclick="setDefaultPassword('password123')"
                class="btn-colorful px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition flex items-center gap-1 cursor-pointer shadow-sm">
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                Set Password Standar (password123)
            </button>
            <button type="button" onclick="generateRandomPassword()"
                class="btn-colorful px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition flex items-center gap-1 cursor-pointer shadow-sm">
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                Generate Password Acak
            </button>
            <button type="button" onclick="copyCurrentPassword()"
                class="btn-colorful px-3 py-1.5 bg-gray-700 hover:bg-gray-800 text-white rounded-lg text-xs font-bold transition flex items-center gap-1 cursor-pointer shadow-sm">
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" /></svg>
                Salin Password
            </button>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row gap-4">
        <div class="w-full sm:w-1/2 flex flex-col space-y-1">
            <label for="admin_password" class="primary-gray font-bold text-xs">Password Baru User</label>
            <div class="relative">
                <input
                    class="w-full primary-gray font-medium rounded-lg py-2 pl-3 pr-10 text-sm border border-gray-300 outline-none focus:ring-2 focus:ring-blue-500 bg-white"
                    placeholder="Masukkan password baru (minimal 8 karakter)" type="password" name="password" id="admin_password" minlength="8">
                <button type="button" onclick="togglePasswordVisibility('admin_password', 'toggleEyeIcon1')"
                    class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700 transition" title="Lihat/Sembunyikan Password">
                    <svg id="toggleEyeIcon1" class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                </button>
            </div>
            @error('password')
                <span class="text-red-600 text-xs">{{ $message }}</span>
            @enderror
        </div>

        <div class="w-full sm:w-1/2 flex flex-col space-y-1">
            <label for="admin_password_confirmation" class="primary-gray font-bold text-xs">Ulangi Konfirmasi Password</label>
            <div class="relative">
                <input
                    class="w-full primary-gray font-medium rounded-lg py-2 pl-3 pr-10 text-sm border border-gray-300 outline-none focus:ring-2 focus:ring-blue-500 bg-white"
                    placeholder="Ulangi password baru yang sama" type="password" name="password_confirmation" id="admin_password_confirmation" minlength="8">
                <button type="button" onclick="togglePasswordVisibility('admin_password_confirmation', 'toggleEyeIcon2')"
                    class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-700 transition" title="Lihat/Sembunyikan Password">
                    <svg id="toggleEyeIcon2" class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                </button>
            </div>
        </div>
    </div>
</div>
