{{-- AWAL Tabel Ringkasan seluruh pegawai --}}
<div id="tab-semua" class="tab-pane block">
    <div class="bg-white border-2 border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="dashboard-table-heading">
            <h3 class="font-bold text-gray-900 text-sm">Daftar pegawai</h3>
            <input type="search" id="employeeSearchInput" oninput="filterPegawaiSearch()"
                aria-label="Cari nama atau divisi pegawai" placeholder="Cari nama atau divisi"
                class="table-filter px-3 py-1.5 text-sm">
        </div>

        <div class="overflow-x-auto">
            <table data-dashboard-attendance data-mobile-pages class="dashboard-attendance-table w-full border-collapse text-left text-sm" id="tableSemuaPegawai">
                <thead class="bg-gray-100 text-gray-700 text-xs uppercase font-extrabold tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Pegawai</th>
                        <th class="py-3 px-4">Divisi</th>
                        <th class="py-3 px-4 text-center">Status Kehadiran</th>
                        <th class="py-3 px-4 text-center">Jam Masuk</th>
                        <th class="py-3 px-4 text-center">Jam Pulang</th>
                        <th class="py-3 px-4 text-center">Foto / Bukti</th>
                        <th class="py-3 px-4 text-center">Aktivitas Monev</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    {{-- Pegawai Masuk / Hadir --}}
                    @foreach($listMasuk as $item)
                        @php
                            $isTelat = $item['is_late'] ?? ($item['attendance']->check_in_status === 'terlambat');
                        @endphp
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="pegawai-row hover:bg-gray-50 transition {{ $isTelat ? 'bg-amber-50/30' : '' }}" data-name="{{ mb_strtolower($item['employee']->user?->name ?? '') }}" data-role="{{ mb_strtolower($item['employee']->role?->name ?? '') }}">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">
                                <div class="flex items-center gap-2">
                                    <span>{{ $item['employee']->user->name }}</span>
                                    @if($isTelat)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300">TELAT</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">TEPAT WAKTU</span>
                                    @endif
                                </div>
                            </td>
                            <td data-column="Divisi" class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                    {{ $item['employee']->role?->name ?? 'Non-ASN' }}
                                </span>
                            </td>
                            <td data-column="Status Kehadiran" class="py-3.5 px-4 text-center">
                                @if($isTelat)
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                        Terlambat
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        Tepat Waktu
                                    </span>
                                @endif
                            </td>
                            <td data-column="Jam Masuk" class="py-3.5 px-4 text-center font-bold text-gray-800">
                                {{ substr($item['attendance']->check_in_time, 0, 5) }} WIB
                            </td>
                            <td data-column="Jam Pulang" class="py-3.5 px-4 text-center text-gray-600 font-medium">
                                {{ $item['attendance']->check_out_time ? substr($item['attendance']->check_out_time, 0, 5) . ' WIB' : 'Belum Pulang' }}
                            </td>
                            <td data-column="Foto / Bukti" class="py-3.5 px-4 text-center">
                                @if($item['attendance']->check_in_photo)
                                    <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $item['attendance']->check_in_photo]) }}"
                                        class="size-10 mx-auto rounded-full object-cover border-2 {{ $isTelat ? 'border-amber-500' : 'border-emerald-500' }} cursor-pointer shadow hover:scale-110 transition"
                                        data-dashboard-photo="{{ route('photo.preview', ['path' => $item['attendance']->check_in_photo, 'original' => 1]) }}" data-photo-title="Foto Masuk: {{ $item['employee']->user->name }}">
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td data-column="Aktivitas Monev" class="py-3.5 px-4 text-center">
                                @if(isset($item['monev_activities']) && $item['monev_activities']->isNotEmpty())
                                    <div class="flex items-center justify-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-bold text-[11px]">
                                            {{ $item['monev_activities']->count() }} Kegiatan
                                        </span>
                                        <button type="button" data-employee="{{ $item['employee']->user->name }}" data-dashboard-activities="{{ $item['monev_activities']->toJson() }}"
                                            class="btn-colorful px-2.5 py-1 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white rounded-lg text-[11px] font-bold transition shadow-sm border border-transparent">
                                            Lihat
                                        </button>
                                    </div>
                                @else
                                    <span class="text-gray-400 italic text-[11px]">Belum mengisi</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    {{-- Pegawai Sakit (Surat Dokter) --}}
                    @foreach($listSakit as $item)
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="pegawai-row hover:bg-gray-50 transition bg-pink-50/25" data-name="{{ mb_strtolower($item['employee']->user?->name ?? '') }}" data-role="{{ mb_strtolower($item['employee']->role?->name ?? '') }}">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">
                                <div class="flex items-center gap-2">
                                    <span>{{ $item['employee']->user->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-pink-100 text-pink-800 border border-pink-300">SAKIT</span>
                                </div>
                            </td>
                            <td data-column="Divisi" class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                    {{ $item['employee']->role?->name ?? 'Non-ASN' }}
                                </span>
                            </td>
                            <td data-column="Status Kehadiran" class="py-3.5 px-4 text-center">
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-pink-100 text-pink-800 border border-pink-300">
                                    Sakit (Dokter)
                                </span>
                            </td>
                            <td data-column="Jam masuk dan pulang" colspan="2" class="py-3.5 px-4 text-center text-xs text-pink-700 font-medium">
                                Keterangan: {{ Str::limit($item['reason'], 45) }}
                            </td>
                            <td data-column="Foto / Bukti" class="py-3.5 px-4 text-center">
                                @if($item['attachment'])
                                    <button type="button" data-dashboard-photo="{{ route('photo.preview', ['path' => $item['attachment'], 'original' => 1]) }}" data-photo-title="Surat Sakit: {{ $item['employee']->user->name }}"
                                        class="btn-colorful px-2.5 py-1 bg-pink-600 hover:bg-pink-700 text-white text-[11px] font-bold rounded-lg shadow-sm transition">
                                        Lihat Surat
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td data-column="Aktivitas Monev" class="py-3.5 px-4 text-center text-xs text-gray-400 italic">-</td>
                        </tr>
                    @endforeach

                    {{-- Pegawai Izin & Cuti --}}
                    @foreach($listIzin as $item)
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="pegawai-row hover:bg-gray-50 transition bg-purple-50/25" data-name="{{ mb_strtolower($item['employee']->user?->name ?? '') }}" data-role="{{ mb_strtolower($item['employee']->role?->name ?? '') }}">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">{{ $item['employee']->user->name }}</td>
                            <td data-column="Divisi" class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                    {{ $item['employee']->role?->name ?? 'Non-ASN' }}
                                </span>
                            </td>
                            <td data-column="Status Kehadiran" class="py-3.5 px-4 text-center">
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-300">
                                    Izin / Cuti
                                </span>
                            </td>
                            <td data-column="Jam masuk dan pulang" colspan="2" class="py-3.5 px-4 text-center text-xs text-purple-700 font-medium">
                                Keterangan: {{ Str::limit($item['reason'], 45) }}
                            </td>
                            <td data-column="Foto / Bukti" class="py-3.5 px-4 text-center">
                                @if($item['attachment'])
                                    <button type="button" data-dashboard-photo="{{ route('photo.preview', ['path' => $item['attachment'], 'original' => 1]) }}" data-photo-title="Lampiran Izin: {{ $item['employee']->user->name }}"
                                        class="btn-colorful px-2.5 py-1 bg-purple-600 hover:bg-purple-700 text-white text-[11px] font-bold rounded-lg shadow-sm transition">
                                        Lihat Bukti
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td data-column="Aktivitas Monev" class="py-3.5 px-4 text-center text-xs text-gray-400 italic">-</td>
                        </tr>
                    @endforeach

                    {{-- Pegawai Tanpa Keterangan (Alpha) --}}
                    @foreach($listTanpaKeterangan as $item)
                        <tr data-division="{{ $item['employee']->role?->id ?? 'unassigned' }}" class="pegawai-row hover:bg-gray-50 transition bg-rose-50/20" data-name="{{ mb_strtolower($item['employee']->user?->name ?? '') }}" data-role="{{ mb_strtolower($item['employee']->role?->name ?? '') }}">
                            <td data-column="Pegawai" class="py-3.5 px-4 font-bold text-gray-900">{{ $item['employee']->user->name }}</td>
                            <td data-column="Divisi" class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                    {{ $item['employee']->role?->name }}
                                </span>
                            </td>
                            <td data-column="Status Kehadiran" class="py-3.5 px-4 text-center">
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                    Tanpa Keterangan
                                </span>
                            </td>
                            <td data-column="Jam masuk dan pulang" colspan="2" class="py-3.5 px-4 text-center text-xs text-rose-600 italic">
                                Belum melakukan presensi pada tanggal ini
                            </td>
                            <td data-column="Foto / Bukti" class="py-3.5 px-4 text-center">
                                @if($item['employee']->phone_number)
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $item['employee']->phone_number)) }}" target="_blank"
                                        class="btn-colorful inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold shadow-sm transition">
                                        WhatsApp
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td data-column="Aktivitas Monev" class="py-3.5 px-4 text-center text-xs text-gray-400 italic">-</td>
                        </tr>
                    @endforeach

                    <tr id="noRowsFoundSemua" class="hidden">
                        <td colspan="7" class="py-12 text-center">
                            <div class="max-w-md mx-auto bg-gray-50 border border-gray-200 rounded-2xl p-6 shadow-sm">
                                <svg class="size-10 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <p id="noRowsText" class="text-xs font-bold text-gray-700">Tidak ada pegawai yang cocok dengan filter.</p>
                                <button type="button" onclick="resetPegawaiSearch()" class="mt-3 px-4 py-1.5 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white border-2 border-yellow-300 shadow transition inline-flex items-center gap-1.5 cursor-pointer">
                                    Hapus filter
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
{{-- AKHIR Tabel Ringkasan seluruh pegawai --}}
