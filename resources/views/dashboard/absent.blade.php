{{-- AWAL Tabel Ringkasan tanpa keterangan --}}
{{-- ========================================================================= --}}
{{-- Tab 4: Tanpa Keterangan (Alpha)                                           --}}
{{-- ========================================================================= --}}
<div id="tab-alpha" class="tab-pane hidden">
    <div class="bg-white border-2 border-rose-300 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-rose-50/70 flex justify-between items-center">
            <div>
                <h3 class="font-extrabold text-rose-950 text-sm">Daftar Pegawai yang Belum Hadir / Tanpa Keterangan</h3>
                <p class="text-xs text-rose-700">Dapat segera dihubungi untuk konfirmasi kehadiran atau penugasan lapangan.</p>
            </div>
            <span class="text-xs font-black text-rose-800 bg-rose-100 px-3 py-1 rounded-full border border-rose-300">
                {{ count($listTanpaKeterangan) }} Pegawai
            </span>
        </div>
        <div class="overflow-x-auto">
            <table data-dashboard-attendance data-mobile-pages class="dashboard-attendance-table w-full border-collapse text-left text-sm">
                <thead class="bg-gray-100 text-gray-700 text-xs uppercase font-extrabold">
                    <tr>
                        <th class="py-3 px-4">Pegawai</th>
                        <th class="py-3 px-4">Divisi</th>
                        <th class="py-3 px-4">NIK</th>
                        <th class="py-3 px-4">No. HP / WhatsApp</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($listTanpaKeterangan as $item)
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="hover:bg-gray-50 transition">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">{{ $item['employee']->user->name }}</td>
                            <td data-column="Divisi" class="py-3.5 px-4 text-xs font-semibold text-gray-700">{{ $item['employee']->role?->name }}</td>
                            <td data-column="NIK" class="py-3.5 px-4 text-xs text-gray-500">{{ $item['employee']->nik ?? '-' }}</td>
                            <td data-column="No. HP / WhatsApp" class="py-3.5 px-4 text-xs font-medium text-gray-800">{{ $item['employee']->phone_number ?? '-' }}</td>
                            <td data-column="Status" class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                    Belum Hadir
                                </span>
                            </td>
                            <td data-column="Aksi Cepat" class="py-3.5 px-4 text-center">
                                @if($item['employee']->phone_number)
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $item['employee']->phone_number)) }}" target="_blank"
                                        class="btn-colorful inline-flex items-center gap-1.5 px-3 py-1.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                                        Hubungi WhatsApp
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-emerald-600 font-bold text-xs">Semua pegawai telah hadir atau memiliki keterangan izin resmi pada tanggal ini!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
{{-- AKHIR Tabel Ringkasan tanpa keterangan --}}
