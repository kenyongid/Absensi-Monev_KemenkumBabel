{{-- AWAL Tabel Ringkasan pegawai izin dan cuti --}}
{{-- ========================================================================= --}}
{{-- Tab 6: Izin & Cuti Resmi                                                  --}}
{{-- ========================================================================= --}}
<div id="tab-izin" class="tab-pane hidden">
    <div class="bg-white border-2 border-purple-300 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-purple-50/60 flex justify-between items-center">
            <div>
                <h3 class="font-extrabold text-purple-950 text-sm">Daftar Pegawai yang Sedang Izin / Cuti</h3>
                <p class="text-xs text-purple-700">Permohonan izin atau cuti resmi yang telah disetujui atasan.</p>
            </div>
            <span class="text-xs font-black text-purple-800 bg-purple-100 px-3 py-1 rounded-full border border-purple-300">
                {{ count($listIzin) }} Pegawai Izin/Cuti
            </span>
        </div>
        <div class="overflow-x-auto">
            <table data-dashboard-attendance data-mobile-pages class="dashboard-attendance-table w-full border-collapse text-left text-sm">
                <thead class="bg-gray-100 text-gray-700 text-xs uppercase font-extrabold">
                    <tr>
                        <th class="py-3 px-4">Pegawai</th>
                        <th class="py-3 px-4">Divisi</th>
                        <th class="py-3 px-4">Kategori Izin</th>
                        <th class="py-3 px-4">Alasan Izin</th>
                        <th class="py-3 px-4 text-center">Bukti / Lampiran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($listIzin as $item)
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="hover:bg-gray-50 transition">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">{{ $item['employee']->user->name }}</td>
                            <td data-column="Divisi" class="py-3.5 px-4 text-xs font-semibold text-gray-600">{{ $item['employee']->role?->name }}</td>
                            <td data-column="Kategori Izin" class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-300">
                                    {{ ucfirst(str_replace('_', ' ', $item['category'])) }}
                                </span>
                            </td>
                            <td data-column="Alasan Izin" class="py-3.5 px-4 text-xs text-gray-700 max-w-sm">{{ $item['reason'] }}</td>
                            <td data-column="Bukti / Lampiran" class="py-3.5 px-4 text-center">
                                @if($item['attachment'])
                                    <button type="button" data-dashboard-photo="{{ route('photo.preview', ['path' => $item['attachment'], 'original' => 1]) }}" data-photo-title="Lampiran Izin: {{ $item['employee']->user->name }}"
                                        class="btn-colorful px-3 py-1.5 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-sm border border-transparent">
                                        Buka Bukti Izin
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400 italic">Tidak ada lampiran</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-gray-400 text-xs">Tidak ada pegawai yang sedang izin atau cuti pada tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
{{-- AKHIR Tabel Ringkasan pegawai izin dan cuti --}}
