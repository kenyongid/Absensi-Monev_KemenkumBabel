{{-- AWAL Tabel Ringkasan pegawai hadir --}}
{{-- ========================================================================= --}}
{{-- Tab 3: Masuk (Hadir)                                                      --}}
{{-- ========================================================================= --}}
<div id="tab-masuk" class="tab-pane hidden">
    <div class="bg-white border-2 border-emerald-300 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-emerald-50/60 flex justify-between items-center">
            <div>
                <h3 class="font-extrabold text-emerald-950 text-sm">Daftar Seluruh Pegawai yang Masuk / Hadir</h3>
                <p class="text-xs text-emerald-700">Termasuk pegawai tepat waktu dan yang terlambat.</p>
            </div>
            <span class="text-xs font-black text-emerald-800 bg-emerald-100 px-3 py-1 rounded-full border border-emerald-300">
                {{ count($listMasuk) }} Pegawai Hadir
            </span>
        </div>
        <div class="overflow-x-auto">
            <table data-dashboard-attendance data-mobile-pages class="dashboard-attendance-table w-full border-collapse text-left text-sm">
                <thead class="bg-gray-100 text-gray-700 text-xs uppercase font-extrabold">
                    <tr>
                        <th class="py-3 px-4">Pegawai</th>
                        <th class="py-3 px-4">Divisi</th>
                        <th class="py-3 px-4 text-center">Waktu Masuk</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Waktu Pulang</th>
                        <th class="py-3 px-4 text-center">Foto Wajah</th>
                        <th class="py-3 px-4">Aktivitas Monev</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($listMasuk as $item)
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="hover:bg-gray-50 transition">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">{{ $item['employee']->user->name }}</td>
                            <td data-column="Divisi" class="py-3.5 px-4 text-xs font-semibold text-gray-600">{{ $item['employee']->role?->name }}</td>
                            <td data-column="Waktu Masuk" class="py-3.5 px-4 text-center font-bold text-gray-800">
                                {{ substr($item['attendance']->check_in_time, 0, 5) }} WIB
                            </td>
                            <td data-column="Status" class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $item['attendance']->check_in_status === 'tepat_waktu' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                            <td data-column="Waktu Pulang" class="py-3.5 px-4 text-center text-xs">
                                {{ $item['attendance']->check_out_time ? substr($item['attendance']->check_out_time, 0, 5) . ' WIB' : 'Belum Pulang' }}
                            </td>
                            <td data-column="Foto Wajah" class="py-3.5 px-4 text-center">
                                @if($item['attendance']->check_in_photo)
                                    <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $item['attendance']->check_in_photo]) }}"
                                        class="size-11 mx-auto rounded-full object-cover border-2 border-emerald-500 cursor-pointer shadow hover:scale-110 transition"
                                        data-dashboard-photo="{{ route('photo.preview', ['path' => $item['attendance']->check_in_photo, 'original' => 1]) }}" data-photo-title="Foto Wajah Masuk: {{ $item['employee']->user->name }}">
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td data-column="Aktivitas Monev" class="py-3.5 px-4 text-xs">
                                @if(isset($item['monev_activities']) && $item['monev_activities']->isNotEmpty())
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[11px]">
                                            {{ $item['monev_activities']->count() }} Kegiatan
                                        </span>
                                        <button type="button" data-employee="{{ $item['employee']->user->name }}" data-dashboard-activities="{{ $item['monev_activities']->toJson() }}"
                                            class="btn-colorful px-2.5 py-1 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white rounded text-[11px] font-bold transition shadow-sm border border-transparent">
                                            Lihat Kegiatan
                                        </button>
                                    </div>
                                @else
                                    <span class="text-gray-400 italic text-[11px]">Belum mengisi kegiatan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-400 text-xs">Belum ada pegawai yang melakukan absensi masuk pada tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
{{-- AKHIR Tabel Ringkasan pegawai hadir --}}
