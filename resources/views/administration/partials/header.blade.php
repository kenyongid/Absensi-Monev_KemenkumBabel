{{-- Dashboard Header --}}
<div class="bg-gradient-to-r from-slate-800 to-indigo-900 text-white rounded-2xl p-6 shadow-md mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <div class="inline-flex items-center gap-2 bg-indigo-500/30 text-indigo-100 text-xs px-3 py-1 rounded-full font-medium mb-2 backdrop-blur-sm">
            <span class="size-2 rounded-full bg-emerald-400"></span>
            Dashboard Perizinan & Surat Sakit Non-ASN
        </div>
        <h1 class="text-2xl font-bold">Dashboard Pengajuan Izin & Cuti Pegawai</h1>
        <p class="text-indigo-200 text-sm mt-1">
            Kelola dan pantau perizinan kerja, surat keterangan sakit dokter, cuti tahunan, dan status persetujuan atasan.
        </p>
    </div>
    <div>
        <a href="{{ route('administration.create') }}"
            style="background-color: #2563eb; color: #ffffff !important; border: 2px solid #facc15;"
            class="btn-colorful hover:bg-blue-700 text-white text-sm px-5 py-2.5 rounded-xl font-black inline-flex items-center gap-2 shadow-lg transition active:shadow-inner cursor-pointer">
            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Buat Pengajuan Izin Baru
        </a>
    </div>
</div>
