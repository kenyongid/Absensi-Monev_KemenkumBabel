{{-- AWAL Tabel Ringkasan pegawai sakit --}}
{{-- ========================================================================= --}}
{{-- Tab 5: Sakit (Surat Dokter)                                               --}}
{{-- ========================================================================= --}}
<div id="tab-sakit" class="tab-pane hidden">
    <div class="bg-white border-2 border-pink-300 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-pink-50/70 flex justify-between items-center">
            <div>
                <h3 class="font-extrabold text-pink-950 text-sm flex items-center gap-2">
                    <span class="p-1 rounded bg-pink-500 text-white">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                    </span>
                    Daftar Pegawai yang Sakit (Surat Keterangan Dokter)
                </h3>
                <p class="text-xs text-pink-700 mt-0.5">Pegawai yang mengajukan izin sakit disertai lampiran surat dokter yang telah diverifikasi.</p>
            </div>
            <span class="text-xs font-black text-pink-800 bg-pink-100 px-3 py-1 rounded-full border border-pink-300">
                {{ count($listSakit) }} Pegawai Sakit
            </span>
        </div>
        <div class="overflow-x-auto">
            <table data-dashboard-attendance data-mobile-pages class="dashboard-attendance-table w-full border-collapse text-left text-sm">
                <thead class="bg-gray-100 text-gray-700 text-xs uppercase font-extrabold">
                    <tr>
                        <th class="py-3 px-4">Pegawai</th>
                        <th class="py-3 px-4">Divisi</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4">Diagnosa / Alasan Sakit</th>
                        <th class="py-3 px-4 text-center">Bukti Surat Dokter</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($listSakit as $item)
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="hover:bg-pink-50/30 transition">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">{{ $item['employee']->user->name }}</td>
                            <td data-column="Divisi" class="py-3.5 px-4 text-xs font-semibold text-gray-600">{{ $item['employee']->role?->name }}</td>
                            <td data-column="Status" class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-pink-100 text-pink-800 border border-pink-300">
                                    Sakit (Surat Dokter)
                                </span>
                            </td>
                            <td data-column="Diagnosa / Alasan Sakit" class="py-3.5 px-4 text-xs text-gray-700 max-w-sm">{{ $item['reason'] }}</td>
                            <td data-column="Bukti Surat Dokter" class="py-3.5 px-4 text-center">
                                @if($item['attachment'])
                                    <button type="button" data-dashboard-photo="{{ route('photo.preview', ['path' => $item['attachment'], 'original' => 1]) }}" data-photo-title="Surat Sakit Dokter: {{ $item['employee']->user->name }}"
                                        class="btn-colorful px-3 py-1.5 bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 text-white rounded-xl text-xs font-bold transition shadow-sm border border-transparent">
                                        Lihat Surat Dokter
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400 italic">Tidak ada lampiran</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-gray-400 text-xs">Alhamdulillah, tidak ada pegawai yang sedang sakit pada tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
{{-- AKHIR Tabel Ringkasan pegawai sakit --}}
