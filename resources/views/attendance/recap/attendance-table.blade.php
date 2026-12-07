{{-- AWAL Tabel rekap, pratinjau foto, dan aksi tinjauan --}}
{{-- Table Data --}}
<div class="bg-white border rounded-xl overflow-hidden shadow-sm">
    <h2 class="p-4 text-base font-bold text-gray-800">Catatan kehadiran dan kegiatan Monev</h2>
    <div class="overflow-x-auto">
        <table class="attendance-recap-table w-full border-collapse text-left">
            <thead class="bg-gray-100 text-gray-700 text-xs uppercase font-semibold">
                <tr>
                    <th class="py-3 px-3">#</th>
                    <th class="py-3 px-3">Tanggal</th>
                    <th class="py-3 px-3">Pegawai Non-ASN</th>
                    <th class="py-3 px-3 text-center">Absen Masuk</th>
                    <th class="py-3 px-3 text-center">Absen Pulang</th>
                    <th class="py-3 px-3 text-center">Status</th>
                    <th class="py-3 px-3 text-center">Monev & Bukti Foto</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-sm">
                @forelse($rows as $index => $row)
                    @php
                        $att = $row['attendance'];
                        $employee = $row['user'];
                        $activities = $row['activities'];
                    @endphp
                    <tr class="hover:bg-gray-50 transition">
                        <td class="recap-row-number py-3 px-3">{{ $rows->firstItem() + $index }}</td>
                        <td class="recap-row-date py-3 px-3 whitespace-nowrap font-medium text-gray-900">
                            {{ $row['date']->locale('id')->translatedFormat('d M Y') }}
                            <div class="text-[11px] text-gray-500">
                                {{ $row['date']->translatedFormat('l') }}
                            </div>
                        </td>
                        <td class="recap-row-name py-3 px-3">
                            <div class="font-semibold text-gray-800">{{ $employee?->name ?? '—' }}</div>
                            <div class="text-xs text-gray-500">{{ $employee?->employee?->role?->name ?? 'Tenaga Non-ASN' }}</div>
                        </td>
                        <td class="recap-evidence py-3 px-3 text-center">
                            <span class="recap-mobile-label">Absen masuk</span>
                            @if($att?->check_in_time)
                                <div class="recap-evidence-content flex items-center justify-center gap-2">
                                    @if($att->check_in_photo)
                                        <button type="button" class="recap-evidence-photo rounded-lg" data-recap-photo="{{ route('photo.preview', ['path' => $att->check_in_photo, 'original' => 1]) }}"
                                            aria-label="Foto masuk {{ $employee?->name }}">
                                            <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $att->check_in_photo]) }}" alt=""
                                                class="size-11 rounded-lg border border-emerald-400 object-cover">
                                        </button>
                                    @endif
                                    <div class="text-xs text-left">
                                        <div class="font-bold text-gray-800">{{ Carbon\Carbon::parse($att->check_in_time)->format('H:i') }} WIB</div>
                                        <div class="text-[10px] {{ $att->check_in_status === 'tepat_waktu' ? 'text-emerald-600 font-semibold' : 'text-amber-600 font-semibold' }}">
                                            {{ $att->check_in_status === 'tepat_waktu' ? 'Tepat Waktu' : 'Terlambat' }}
                                        </div>
                                    </div>
                                </div>
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="recap-evidence py-3 px-3 text-center">
                            <span class="recap-mobile-label">Absen pulang</span>
                            @if($att?->check_out_time)
                                <div class="recap-evidence-content flex items-center justify-center gap-2">
                                    @if($att->check_out_photo)
                                        <button type="button" class="recap-evidence-photo rounded-lg" data-recap-photo="{{ route('photo.preview', ['path' => $att->check_out_photo, 'original' => 1]) }}"
                                            aria-label="Foto pulang {{ $employee?->name }}">
                                            <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $att->check_out_photo]) }}" alt=""
                                                class="size-11 rounded-lg border border-indigo-400 object-cover">
                                        </button>
                                    @endif
                                    <div class="text-xs text-left">
                                        <div class="font-bold text-gray-800">{{ Carbon\Carbon::parse($att->check_out_time)->format('H:i') }} WIB</div>
                                        <div class="text-[10px] text-indigo-600 font-semibold">Tercatat</div>
                                    </div>
                                </div>
                            @else
                                <span class="text-xs text-gray-500">{{ $att?->check_in_time ? 'Belum pulang' : '—' }}</span>
                            @endif
                        </td>
                        <td class="recap-row-status py-3 px-3 text-center">
                            @if(!$att)
                                <span class="text-xs text-gray-500">Tanpa catatan presensi</span>
                            @elseif($att->status === 'hadir')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    Hadir
                                </span>
                            @elseif($att->status === 'terlambat')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                    Terlambat
                                </span>
                            @elseif($att->status === 'izin')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                    Izin
                                </span>
                            @elseif($att->status === 'sakit')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                    Sakit
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                    Alpha
                                </span>
                            @endif
                            @if($att?->check_in_time && in_array(auth()->user()->role, ['admin', 'supervisor'], true))
                                @include('attendance.recap.review', ['record' => $att])
                            @endif
                        </td>
                        <td class="recap-row-monev py-3 px-3 text-center">
                            @if($activities->isNotEmpty())
                                <button type="button" data-recap-monev="recap-monev-{{ $index }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl border border-indigo-200 transition shadow-sm hover:shadow">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Lihat Monev</span>
                                    <span class="px-1.5 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-bold">
                                        {{ $activities->count() }}
                                    </span>
                                </button>
                                <template id="recap-monev-{{ $index }}">
                                    @include('attendance.recap.monev-detail')
                                </template>
                            @else
                                <span class="text-xs text-gray-400 italic">Tidak ada monev</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-gray-500">
                            Tidak ada data kehadiran atau Monev pada periode yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($rows->hasPages())
        <div class="p-4 border-t">
            {{ $rows->withQueryString()->links() }}
        </div>
    @endif
</div>
{{-- AKHIR Tabel rekap, pratinjau foto, dan aksi tinjauan --}}
