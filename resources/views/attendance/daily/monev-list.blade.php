{{-- DAFTAR KEGIATAN YANG TELAH DIISI HARI INI --}}
<div>
    <h3 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2">
        <svg class="size-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        @if($user->canMonitorAttendance())
            Aktivitas & Kegiatan Seluruh Pegawai yang Masuk Hari Ini:
        @else
            Aktivitas & Kegiatan yang Telah Anda Laporkan:
        @endif
    </h3>

    @if($todayActivities->isEmpty())
        <div class="text-center py-10 bg-gray-50 rounded-xl border border-dashed border-gray-300 text-gray-500">
            <svg class="size-10 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
            <p class="text-xs font-semibold text-gray-700">
                @if($user->canMonitorAttendance())
                    Belum ada pegawai yang mencatat kegiatan pekerjaan hari ini.
                @else
                    Belum ada kegiatan pekerjaan yang dicatat.
                @endif
            </p>
            <p class="text-[11px] text-gray-400 mt-0.5">
                @if($user->canMonitorAttendance())
                    Aktivitas dari Satpam, Driver, dan Petugas Kebersihan akan langsung terpantau di sini.
                @elseif($isBeforeClosingTime)
                    Silakan gunakan form di atas untuk mencatat kegiatan Anda.
                @else
                    Batas waktu pengisian pukul {{ $monevClosingTime }} WIB telah berakhir.
                @endif
            </p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($todayActivities as $idx => $act)
                <div class="bg-gray-50 hover:bg-gray-100/80 transition rounded-xl p-4 border border-gray-200">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <div class="flex items-center gap-2">
                            @if($user->canMonitorAttendance())
                                <span class="font-bold text-gray-900 text-xs">{{ $act->user->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                    {{ $act->user->employee?->role?->name ?? 'Pegawai Non-ASN' }}
                                </span>
                            @endif
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow-sm">
                                Kegiatan #{{ $idx + 1 }}
                            </span>
                            <span class="text-xs font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 rounded-lg shadow-sm">
                                Jam {{ Carbon\Carbon::parse($act->time)->format('H:i') }} WIB
                            </span>
                        </div>
                        @if($user->role === 'admin' || ($user->canSubmitAttendance() && $isBeforeClosingTime))
                            {{-- AWAL Form hapus kegiatan Monev --}}
                            <form action="{{ route('attendance.monev.destroy', $act->id) }}" method="POST"
                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan kegiatan #{{ $idx + 1 }} ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-500 hover:text-rose-700 hover:bg-rose-50 p-1.5 rounded-lg text-xs font-semibold transition" title="Hapus kegiatan">
                                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </form>
                            {{-- AKHIR Form hapus kegiatan Monev --}}
                        @endif
                    </div>

                    <div class="space-y-1.5 text-xs text-gray-800">
                        <div>
                            <span class="font-bold text-gray-700">Uraian Tugas:</span>
                            <p class="text-gray-700 mt-0.5 leading-relaxed">{{ $act->activity_description }}</p>
                        </div>

                        @if($act->obstacle && $act->obstacle !== 'Tidak ada kendala')
                            <div class="pt-1">
                                <span class="font-bold text-amber-800">Kendala:</span>
                                <p class="text-amber-900 italic mt-0.5">{{ $act->obstacle }}</p>
                            </div>
                        @endif

                        @if(!empty($act->photos))
                            <div class="pt-2">
                                <span class="font-semibold text-gray-600 block mb-1">Bukti Foto ({{ count($act->photos) }} Foto):</span>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($act->photos as $p)
                                        <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $p]) }}" alt="Foto Kegiatan"
                                            class="size-16 rounded-lg object-cover border-2 border-indigo-200 cursor-pointer hover:opacity-90 shadow-sm transition"
                                            onclick="openPhotoModal('{{ route('photo.preview', ['path' => $p, 'original' => 1]) }}', 'Bukti Foto Kegiatan #{{ $idx + 1 }}')">
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
