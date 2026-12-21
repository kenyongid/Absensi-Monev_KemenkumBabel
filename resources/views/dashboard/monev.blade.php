{{-- AWAL Daftar aktivitas Monev Ringkasan --}}
{{-- ========================================================================= --}}
{{-- Tab 6: Laporan Monev                                             --}}
{{-- ========================================================================= --}}
<div id="tab-monev" class="tab-pane hidden">
    <div class="bg-white border-2 border-indigo-300 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-indigo-50/60 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-indigo-950 text-base flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-indigo-600 text-white">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                    </span>
                    Monitoring Laporan Monev & Aktivitas Pegawai Non-ASN
                </h3>
                <p class="text-xs text-indigo-700 mt-0.5">Rincian kegiatan dan kendala yang dilaporkan pegawai dari setiap divisi.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3.5 py-1 rounded-full text-xs font-black bg-indigo-100 text-indigo-900 border border-indigo-300">
                    Total: {{ $allMonevActivitiesToday->count() }} Kegiatan Tercatat
                </span>
            </div>
        </div>

        @if($allMonevActivitiesToday->isEmpty())
            <div class="text-center py-12 text-gray-400 text-xs">
                <svg class="size-12 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <p class="font-semibold text-gray-600 text-sm">Belum ada pegawai yang mengirimkan aktivitas kegiatan monev pada tanggal ini.</p>
                <p class="text-gray-400 mt-1">Kegiatan akan muncul setelah pegawai menyimpan laporan Monev.</p>
            </div>
        @else
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($allMonevActivitiesToday as $idx => $act)
                    <div class="bg-gray-50 hover:bg-white transition border-2 border-indigo-100 rounded-2xl p-4 shadow-sm hover:shadow-md">
                        <div class="flex items-start justify-between gap-3 pb-3 border-b border-gray-200 mb-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="font-bold text-gray-900 text-sm">{{ $act->user->name }}</h4>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                        {{ $act->user->employee?->role?->name ?? 'Pegawai Non-ASN' }}
                                    </span>
                                </div>
                                <span class="text-[11px] text-gray-500 mt-0.5 block">
                                    Jam Pengisian: <strong class="text-indigo-700">{{ Carbon\Carbon::parse($act->time)->format('H:i') }} WIB</strong>
                                </span>
                            </div>
                            <div class="flex flex-col items-end gap-2">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-black bg-indigo-600 text-white shadow-sm">
                                    #{{ $idx + 1 }}
                                </span>
                                @if(auth()->user()->role === 'admin')
                                    <form method="POST" action="{{ route('attendance.monev.destroy', $act->id) }}"
                                        onsubmit="return confirm('Hapus kegiatan Monev ini beserta fotonya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-action app-action-danger" aria-label="Hapus kegiatan Monev {{ $idx + 1 }}">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-2 text-xs">
                            <div>
                                <span class="font-bold text-gray-700 block mb-0.5">Uraian Aktivitas:</span>
                                <p class="text-gray-800 leading-relaxed bg-white p-2.5 rounded-xl border border-gray-200">{{ $act->activity_description }}</p>
                            </div>

                            @if($act->obstacle && $act->obstacle !== 'Tidak ada kendala')
                                <div>
                                    <span class="font-bold text-amber-800 block mb-0.5">Kendala / Hambatan:</span>
                                    <p class="text-amber-900 bg-amber-50 p-2.5 rounded-xl border border-amber-200 italic">{{ $act->obstacle }}</p>
                                </div>
                            @endif

                            @if(!empty($act->photos))
                                <div class="pt-1">
                                    <span class="font-bold text-gray-700 block mb-1">Bukti Foto Dokumentasi ({{ count($act->photos) }} Foto):</span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($act->photos as $p)
                                            <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $p]) }}" alt="Foto Monev"
                                                class="size-16 rounded-xl object-cover border-2 border-indigo-200 cursor-pointer hover:scale-105 shadow transition"
                                                data-dashboard-photo="{{ route('photo.preview', ['path' => $p, 'original' => 1]) }}" data-photo-title="Bukti Kegiatan: {{ $act->user->name }}">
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
</div>
{{-- AKHIR Daftar aktivitas Monev Ringkasan --}}
