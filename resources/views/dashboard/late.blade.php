{{-- AWAL Tabel Ringkasan pegawai terlambat --}}
{{-- ========================================================================= --}}
{{-- Tab 2: Terlambat / Telat (Khusus Rekap Pegawai yang Datang Terlambat)     --}}
{{-- ========================================================================= --}}
<div id="tab-telat" class="tab-pane hidden">
    <div class="bg-white border-2 border-amber-300 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-amber-50/70 flex justify-between items-center">
            <div>
                <h3 class="font-extrabold text-amber-950 text-sm flex items-center gap-2">
                    <span class="p-1 rounded bg-amber-500 text-white">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                    Daftar Pegawai yang Terlambat Hadir
                </h3>
                <p class="text-xs text-amber-800 mt-0.5">Pegawai yang melakukan absensi masuk setelah batas jam masuk yang ditentukan kantor.</p>
            </div>
            <span class="text-xs font-black text-amber-900 bg-amber-200 px-3 py-1 rounded-full border border-amber-300">
                {{ count($listTelat) }} Pegawai Terlambat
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
                        <th class="py-3 px-4 text-center">Foto Wajah</th>
                        <th class="py-3 px-4 text-center">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($listTelat as $item)
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="hover:bg-amber-50/30 transition">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">{{ $item['employee']->user->name }}</td>
                            <td data-column="Divisi" class="py-3.5 px-4 text-xs font-semibold text-gray-700">{{ $item['employee']->role?->name }}</td>
                            <td data-column="Waktu Masuk" class="py-3.5 px-4 text-center font-black text-amber-800">
                                {{ substr($item['attendance']->check_in_time, 0, 5) }} WIB
                            </td>
                            <td data-column="Status" class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                                    Terlambat
                                </span>
                            </td>
                            <td data-column="Foto Wajah" class="py-3.5 px-4 text-center">
                                @if($item['attendance']->check_in_photo)
                                    <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $item['attendance']->check_in_photo]) }}"
                                        class="size-11 mx-auto rounded-full object-cover border-2 border-amber-500 cursor-pointer shadow hover:scale-110 transition"
                                        data-dashboard-photo="{{ route('photo.preview', ['path' => $item['attendance']->check_in_photo, 'original' => 1]) }}" data-photo-title="Foto Wajah Terlambat: {{ $item['employee']->user->name }}">
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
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
                            <td colspan="6" class="py-10 text-center text-emerald-700 font-bold text-xs bg-emerald-50/20">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="size-8 text-emerald-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    <span>Luar biasa! Tidak ada pegawai yang terlambat hadir pada tanggal ini.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
{{-- AKHIR Tabel Ringkasan pegawai terlambat --}}
