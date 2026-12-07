<x-layouts.layout :title="$title" :active="$active">
    <div class="mx-auto max-w-4xl py-3 sm:px-4 sm:py-8">
        @include('administration.partials.annual-leave-balance')

        <header class="mb-4 flex items-start gap-2.5 rounded-2xl bg-gradient-to-r from-amber-500 via-amber-600 to-orange-600 p-3.5 text-white shadow-xl sm:mb-6 sm:items-center sm:gap-3 sm:p-6">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/20 shadow-inner sm:size-12 sm:rounded-2xl" aria-hidden="true">
                <svg class="size-5 motion-safe:animate-spin sm:size-7" style="animation-duration: 3s;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <div class="min-w-0">
                <span class="mb-1 inline-flex max-w-full items-center gap-1.5 rounded-full bg-white/25 px-2 py-1 text-[10px] font-bold leading-tight text-amber-50 sm:text-xs">
                    <span class="size-1.5 shrink-0 rounded-full bg-yellow-300 motion-safe:animate-ping sm:size-2" aria-hidden="true"></span>
                    HALAMAN TUNGGU PERSETUJUAN
                </span>
                <h1 class="text-lg font-black leading-tight tracking-tight sm:text-2xl">Pengajuan Izin Sedang Diproses</h1>
                <p class="mt-1 text-xs leading-relaxed text-white sm:text-sm">
                    Permohonan Anda sudah tersimpan dan menunggu persetujuan dari pimpinan atau admin.
                </p>
            </div>
        </header>

        <section class="mb-6 overflow-hidden rounded-2xl border-2 border-amber-200/80 bg-white shadow-md" aria-labelledby="leave-request-details">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-200/60 bg-amber-50/50 px-3.5 py-3 sm:p-5">
                <h2 id="leave-request-details" class="flex items-start gap-2 text-sm font-bold text-gray-800 sm:text-base">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                    Rincian Pengajuan yang Sedang Menunggu
                </h2>
                <span class="rounded-full border border-amber-300 bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">
                    Status: Menunggu Persetujuan
                </span>
            </div>

            <div class="space-y-4 p-4 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Kategori Izin -->
                    <div class="bg-gray-50 p-4 rounded-xl border">
                        <span class="text-xs text-gray-500 font-medium">Jenis Izin / Cuti:</span>
                        <div class="text-base font-bold text-gray-800 mt-1">
                            {{ $categories[$pendingLeave->leave_category] ?? ucfirst(str_replace('_', ' ', $pendingLeave->leave_category)) }}
                        </div>
                    </div>

                    <!-- Durasi & Tanggal -->
                    <div class="bg-gray-50 p-4 rounded-xl border">
                        <span class="text-xs text-gray-500 font-medium">Periode & Durasi:</span>
                        <div class="text-base font-bold text-gray-800 mt-1">
                            {{ \Carbon\Carbon::parse($pendingLeave->start_date)->locale('id')->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($pendingLeave->end_date)->locale('id')->translatedFormat('d M Y') }}
                        </div>
                        <div class="text-xs text-indigo-700 font-semibold mt-0.5">
                            Total: {{ $pendingLeave->lama_hari_cuti }} Hari Kerja
                        </div>
                    </div>
                </div>

                <!-- Alasan / Uraian -->
                <div class="bg-gray-50 p-4 rounded-xl border">
                    <span class="text-xs text-gray-500 font-medium">Alasan / Uraian Keperluan Izin:</span>
                    <p class="text-sm mt-1 whitespace-pre-line break-words font-normal leading-relaxed text-gray-800">
                        {{ $pendingLeave->description }}
                    </p>
                </div>

                <!-- Info Perangkat & Bukti Foto Surat Sakit -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Bawa Laptop & Kontak -->
                    <div class="bg-gray-50 p-4 rounded-xl border space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Membawa Laptop / Perangkat Kerja:</span>
                            <span class="font-bold {{ $pendingLeave->bring_laptop ? 'text-emerald-700' : 'text-gray-700' }}">
                                {{ $pendingLeave->bring_laptop ? 'Ya' : 'Tidak' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Dapat Dihubungi saat Izin:</span>
                            <span class="font-bold {{ $pendingLeave->contacted ? 'text-emerald-700' : 'text-gray-700' }}">
                                {{ $pendingLeave->contacted ? 'Ya' : 'Tidak' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between pt-1 border-t text-[11px] text-gray-400">
                            <span>Waktu Mengajukan:</span>
                            <span>{{ $pendingLeave->created_at->locale('id')->translatedFormat('d M Y H:i') }} WIB</span>
                        </div>
                    </div>

                    <!-- Bukti Surat Sakit / Lampiran -->
                    <div class="bg-gray-50 p-4 rounded-xl border">
                        <span class="text-xs text-gray-500 font-medium block mb-2">Lampiran Bukti / Surat Keterangan Dokter:</span>
                        @if($pendingLeave->attachment)
                            @php
                                $ext = strtolower(pathinfo($pendingLeave->attachment, PATHINFO_EXTENSION));
                                $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
                                $url = route('photo.preview', ['path' => $pendingLeave->attachment, 'original' => 1]);
                            @endphp

                            @if($isImg)
                                <div class="flex items-center gap-3">
                                    <img src="{{ $url }}" alt="Surat Sakit" 
                                        class="size-16 rounded-lg object-cover border-2 border-indigo-400 cursor-pointer hover:opacity-90 shadow-sm"
                                        onclick="openPhotoModal('{{ $url }}', 'Bukti Lampiran Surat Sakit')">
                                    <div>
                                        <button type="button" onclick="openPhotoModal('{{ $url }}', 'Bukti Lampiran Surat Sakit')"
                                            class="text-xs font-bold text-indigo-600 hover:text-indigo-800 underline block">
                                            Lihat Foto Surat Sakit
                                        </button>
                                        <span class="text-[10px] text-gray-400">Klik untuk melihat ukuran penuh</span>
                                    </div>
                                </div>
                            @else
                                <a href="{{ $url }}" target="_blank"
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-semibold hover:bg-indigo-100 transition">
                                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                    Unduh Dokumen PDF
                                </a>
                            @endif
                        @else
                            <span class="text-xs text-gray-400 italic">Tidak ada berkas lampiran yang diunggah.</span>
                        @endif
                    </div>
                </div>

                <!-- Tombol Aksi: Batalkan Pengajuan -->
                <div class="grid gap-2 border-t pt-4 sm:grid-cols-[1fr_auto_auto] sm:items-center">
                    <p class="text-xs text-gray-500">
                        Jika perlu mengubah jadwal atau memperbaiki data, batalkan pengajuan ini.
                    </p>
                    <a href="{{ route('attendance.index') }}" class="app-action app-action-secondary min-h-11 w-full text-center sm:w-auto">
                        Kembali ke Absensi
                    </a>
                    {{-- AWAL Form pembatalan pengajuan oleh pemohon --}}
                    <form action="{{ route('administration.destroy', $pendingLeave->id) }}" method="POST" 
                        data-leave-confirm="cancel">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="app-action app-action-danger min-h-11 w-full text-center">
                            Batalkan Pengajuan
                        </button>
                    </form>
                    {{-- AKHIR Form pembatalan pengajuan oleh pemohon --}}
                </div>
            </div>
        </section>

        <!-- Riwayat Izin Sebelumnya (Jika Ada) -->
        @if(isset($pastLeaves) && $pastLeaves->isNotEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h3 class="font-bold text-gray-800 text-sm mb-4 flex items-center gap-2">
                    <svg class="size-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Riwayat Pengajuan Izin / Cuti Sebelumnya
                </h3>

                <div class="divide-y text-xs">
                    @foreach($pastLeaves as $past)
                        <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-gray-800">
                                    {{ $categories[$past->leave_category] ?? $past->leave_category }}
                                </div>
                                <div class="text-gray-500 text-[11px] mt-0.5">
                                    {{ \Carbon\Carbon::parse($past->start_date)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($past->end_date)->translatedFormat('d M Y') }} 
                                    ({{ $past->lama_hari_cuti }} hari)
                                </div>
                                @if($past->approver_note)
                                    <div class="text-[11px] text-gray-600 italic mt-0.5">
                                        Catatan atasan: "{{ $past->approver_note }}"
                                    </div>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if($past->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                        &check; Disetujui
                                    </span>
                                    <a href="{{ route('administration.print', $past->id) }}" target="_blank"
                                        class="btn-colorful px-3 py-1 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-lg text-[11px] font-bold shadow-sm transition flex items-center gap-1 border border-transparent"
                                        title="Download Surat bukti izin dengan QR verifikasi">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                                        <span>Unduh bukti</span>
                                    </a>
                                @elseif($past->status === 'rejected')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">
                                        &times; Ditolak
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                        Menunggu
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Image Preview Modal (Fixed Closing) -->
    <div id="photoModal" style="display: none;" class="fixed inset-0 bg-black/80 z-[100] items-center justify-center p-4">
        <div class="bg-white rounded-2xl overflow-hidden max-w-lg w-full shadow-2xl relative" onclick="event.stopPropagation()">
            <div class="p-3.5 border-b flex justify-between items-center bg-gray-50">
                <h4 id="photoModalTitle" class="text-sm font-bold text-gray-800">Bukti Lampiran</h4>
                <button type="button" onclick="closePhotoModal()" class="text-gray-400 hover:text-gray-700 text-2xl font-bold w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-200 transition">&times;</button>
            </div>
            <div class="p-4 flex justify-center bg-black">
                <img id="photoModalImg" src="" class="max-h-[75vh] object-contain rounded">
            </div>
            <div class="p-3 bg-gray-50 border-t flex justify-end">
                <button type="button" onclick="closePhotoModal()" class="app-action app-action-secondary min-h-11">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        function openPhotoModal(src, title) {
            const modal = document.getElementById('photoModal');
            document.getElementById('photoModalImg').src = src;
            document.getElementById('photoModalTitle').innerText = title;
            modal.style.display = 'flex';
        }

        function closePhotoModal() {
            const modal = document.getElementById('photoModal');
            if (modal) modal.style.display = 'none';
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closePhotoModal();
        });

        document.addEventListener('DOMContentLoaded', function() {
            const el = document.getElementById('photoModal');
            if (el) {
                el.addEventListener('click', function(e) {
                    if (e.target === this) closePhotoModal();
                });
            }
        });
    </script>
    <script src="{{ asset('js/administration.js') }}?v={{ filemtime(public_path('js/administration.js')) }}" defer></script>
</x-layouts.layout>
