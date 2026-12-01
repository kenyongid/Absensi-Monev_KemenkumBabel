{{-- Summary Stat Cards --}}
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <div class="bg-white border rounded-xl p-4 shadow-sm">
        <div class="text-xs font-semibold text-gray-500 uppercase">Total Tercatat</div>
        <div class="text-2xl font-bold text-gray-900 mt-1" data-count-up>{{ $stats['total'] }}</div>
        <div class="text-[11px] text-gray-400 mt-0.5">Hari Kerja</div>
    </div>
    <div class="bg-white border border-emerald-100 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-semibold text-emerald-600 uppercase">Hadir Tepat Waktu</div>
        <div class="text-2xl font-bold text-emerald-700 mt-1" data-count-up>{{ $stats['tepat_waktu'] }}</div>
        <div class="text-[11px] text-emerald-500 mt-0.5">Sesuai Ketentuan Jam</div>
    </div>
    <div class="bg-white border border-amber-100 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-semibold text-amber-600 uppercase">Hadir Terlambat</div>
        <div class="text-2xl font-bold text-amber-700 mt-1" data-count-up>{{ $stats['terlambat'] }}</div>
        <div class="text-[11px] text-amber-500 mt-0.5">Melewati Batas Masuk</div>
    </div>
    <div class="bg-white border border-blue-100 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-semibold text-blue-600 uppercase">Izin / Cuti</div>
        <div class="text-2xl font-bold text-blue-700 mt-1" data-count-up>{{ $stats['izin'] }}</div>
        <div class="text-[11px] text-blue-500 mt-0.5">Disetujui Atasan</div>
    </div>
    <div class="bg-white border border-purple-100 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-semibold text-purple-600 uppercase">Sakit</div>
        <div class="text-2xl font-bold text-purple-700 mt-1" data-count-up>{{ $stats['sakit'] }}</div>
        <div class="text-[11px] text-purple-500 mt-0.5">Surat Dokter</div>
    </div>
    <div class="bg-white border border-blue-100 rounded-xl p-4 shadow-sm">
        <div class="text-xs font-semibold text-blue-700 uppercase">Kegiatan Monev</div>
        <div class="text-2xl font-bold text-blue-900 mt-1" data-count-up>{{ $activities->total() }}</div>
        <div class="text-[11px] text-blue-700 mt-0.5">Tercatat bulan ini</div>
    </div>
</div>
