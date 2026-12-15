{{-- AWAL Tabel status izin dan cuti beserta aksi per peran --}}
@php
    $limited = auth()->user()->role === 'outsourcing';
@endphp
{{-- Tabel Rekapitulasi Izin --}}
<div class="bg-white border rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="leave-table w-full border-collapse text-left">
            <thead class="bg-gray-100 text-gray-700 text-xs uppercase font-bold tracking-wider">
                <tr>
                    <th class="py-3.5 px-3">#</th>
                    <th class="py-3.5 px-3">Pegawai Non-ASN</th>
                    @unless($limited)<th class="py-3.5 px-3">Jenis Izin</th>@endunless
                    <th class="py-3.5 px-3">Tanggal Mulai & Berakhir</th>
                    @unless($limited)<th class="py-3.5 px-3">Alasan / Uraian</th>
                    <th class="py-3.5 px-3 text-center">Bukti Surat Sakit / Foto</th>@endunless
                    <th class="py-3.5 px-3 text-center">Status</th>
                    @unless($limited)<th class="py-3.5 px-3 text-center">Aksi</th>@endunless
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-sm">
                @forelse ($administrations as $index => $item)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="py-3 px-3 text-gray-500">{{ $administrations->firstItem() + $index }}</td>

                        {{-- Pegawai Non-ASN --}}
                        <td class="py-3 px-3">
                            <div class="font-bold text-gray-900">{{ $item->user?->name ?? 'User N/A' }}</div>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-100 text-blue-800">
                                {{ $item->user?->employee?->role?->name ?? 'Non-ASN' }}
                            </span>
                        </td>

                        {{-- Jenis Izin --}}
                        @unless($limited)
                        <td class="py-3 px-3">
                            <span class="font-semibold text-gray-800">
                                {{ $categories[$item->leave_category] ?? ucfirst(str_replace('_', ' ', $item->leave_category)) }}
                            </span>
                        </td>
                        @endunless

                        {{-- Tanggal Mulai & Berakhir --}}
                        <td class="py-3 px-3 whitespace-nowrap">
                            <div class="flex items-center gap-1.5 text-xs text-gray-800 font-semibold">
                                <span class="text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                                    Mulai: {{ \Carbon\Carbon::parse($item->start_date)->locale('id')->translatedFormat('d M Y') }}
                                </span>
                            </div>
                            <div class="flex items-center gap-1.5 text-xs text-gray-800 font-semibold mt-1">
                                <span class="text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                                    Selesai: {{ \Carbon\Carbon::parse($item->end_date)->locale('id')->translatedFormat('d M Y') }}
                                </span>
                            </div>
                            <div class="text-[11px] text-gray-500 mt-1 font-medium">
                                Durasi: <span class="font-bold text-gray-700">{{ $item->lama_hari_cuti }} Hari Kerja</span>
                            </div>
                        </td>

                        @unless($limited)
                        <td class="leave-table-description py-3 px-3 max-w-xs">
                            <p class="text-xs text-gray-700 leading-relaxed">{{ $item->description }}</p>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1 text-[11px] text-gray-400">
                                <span>Bawa Laptop: {{ $item->bring_laptop ? 'Ya' : 'Tidak' }}</span>
                                <span>&bull;</span>
                                <span>Bisa Dihubungi: {{ $item->contacted ? 'Ya' : 'Tidak' }}</span>
                            </div>
                        </td>

                        {{-- Bukti Foto Surat Sakit / Lampiran --}}
                        <td class="py-3 px-3 text-center">
                            @if($item->attachment)
                                @php
                                    $ext = strtolower(pathinfo($item->attachment, PATHINFO_EXTENSION));
                                    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
                                    $fileUrl = route('photo.preview', ['path' => $item->attachment, 'original' => 1]);
                                @endphp

                                @if($isImage)
                                    <div class="flex flex-col items-center gap-1">
                                        <img loading="lazy" decoding="async" src="{{ $fileUrl }}" alt="Surat Sakit"
                                            class="size-14 rounded-lg object-cover border-2 border-purple-400 shadow cursor-pointer hover:scale-105 transition"
                                            data-leave-photo="{{ $fileUrl }}" data-photo-title="Bukti lampiran {{ $item->user?->name }}"
                                            onclick="openSuratModal(this.dataset.leavePhoto, this.dataset.photoTitle)">
                                        <span class="text-[10px] text-purple-700 font-semibold">Surat Sakit</span>
                                    </div>
                                @else
                                    <a href="{{ $fileUrl }}" target="_blank"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-purple-50 text-purple-700 border border-purple-200 text-xs font-semibold hover:bg-purple-100 transition">
                                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                        </svg>
                                        Dokumen PDF
                                    </a>
                                @endif
                            @else
                                <span class="text-xs text-gray-400 italic">Tidak ada bukti</span>
                            @endif
                        </td>

                        @endunless
                        <td class="py-3 px-3 text-center whitespace-nowrap">
                            @if($item->status === 'approved')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                    &check; Disetujui
                                </span>
                            @elseif($item->status === 'rejected')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800" title="{{ $limited ? '' : $item->approver_note }}">
                                    &times; Ditolak
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 animate-pulse">
                                    &bull; Menunggu
                                </span>
                            @endif

                            @if(!$limited && $item->approver_note)
                                <div class="leave-table-note text-[11px] text-gray-500 mt-1 italic" title="{{ $limited ? '' : $item->approver_note }}">
                                    "{{ $item->approver_note }}"
                                </div>
                            @endif
                        </td>

                        {{-- Aksi --}}
                        @unless($limited)
                        <td class="leave-table-actions py-3 px-3 text-center">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                {{-- Tombol Cetak Bukti Izin jika Disetujui --}}
                                @if(!$limited && $item->status === 'approved')
                                    <a href="{{ route('administration.print', $item->id) }}" target="_blank"
                                        class="leave-print-button btn-colorful bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition inline-flex items-center gap-1.5 border border-transparent"
                                        title="Cetak bukti izin">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                                        <span>Cetak bukti</span>
                                    </a>
                                @endif

                                {{-- Tombol Setujui / Tolak bagi Admin & Supervisor --}}
                                @if(in_array(auth()->user()->role, ['admin', 'supervisor']) && $item->status === 'pending')
                                    @if(auth()->user()->role === 'admin')
                                        <x-layouts.supervisor-select :id="'leave-signer-'.$item->id" :supervisors="$supervisors" :form="'approve-leave-'.$item->id" />
                                    @endif
                                    <div class="leave-decision-group">
                                        {{-- AWAL Form persetujuan izin dan cuti --}}
                                        <form id="approve-leave-{{ $item->id }}" action="{{ route('administration.approve', $item->id) }}" method="POST" data-leave-confirm="approve">
                                            @csrf
                                            <button type="submit" class="app-action app-action-success leave-decision">Setujui</button>
                                        </form>
                                        {{-- AKHIR Form persetujuan izin dan cuti --}}
                                        <button type="button" onclick="openRejectModal(this.dataset.rejectUrl)"
                                            data-reject-url="{{ route('administration.reject', $item->id, false) }}" aria-haspopup="dialog"
                                            class="app-action app-action-danger leave-decision">Tolak</button>
                                    </div>
                                @endif

                                @if($item->status === 'pending' && $item->user_id === auth()->id() && auth()->user()->canSubmitAttendance())
                                    <a href="{{ route('administration.edit', $item->id) }}" class="p-1.5 text-gray-500 hover:text-blue-600 transition" title="Edit">
                                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </a>
                                @endif

                                @if((in_array(auth()->user()->role, ['admin', 'supervisor'], true) && $item->status !== 'pending') || (auth()->user()->role === 'user' && $item->user_id === auth()->id() && $item->status === 'pending'))
                                    {{-- AWAL Form hapus pengajuan yang sudah diputuskan --}}
                                    <form action="{{ route('administration.destroy', $item->id) }}" method="POST" class="inline" data-leave-confirm="delete">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="leave-print-button rounded-lg text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                            Hapus
                                        </button>
                                    </form>
                                    {{-- AKHIR Form hapus pengajuan yang sudah diputuskan --}}
                                @endif
                            </div>
                        </td>
                        @endunless
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $limited ? 4 : 8 }}" class="text-center py-12 text-gray-400">
                            <svg class="size-12 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Belum ada data pengajuan izin atau surat sakit yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($administrations->hasPages())
        <div class="p-4 border-t">
            {{ $administrations->withQueryString()->links() }}
        </div>
    @endif
</div>
{{-- AKHIR Tabel status izin dan cuti beserta aksi per peran --}}
