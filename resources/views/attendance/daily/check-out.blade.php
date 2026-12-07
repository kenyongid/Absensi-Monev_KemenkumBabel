{{-- Box Status Absen Pulang (Hanya Foto Wajah & GPS) --}}
<div class="bg-white border rounded-xl p-5 shadow-sm relative overflow-hidden">
    <div class="flex items-center justify-between mb-4 border-b pb-3">
        <div class="flex items-center gap-2">
            <span class="p-2 rounded-lg bg-indigo-50 text-indigo-600">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
            </span>
            <h3 class="font-bold text-gray-800">Absen pulang</h3>
        </div>
        @if($attendance && $attendance->check_out_time)
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Sudah Pulang</span>
        @elseif($attendance && $attendance->check_in_time)
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 animate-pulse">Sedang Bekerja</span>
        @else
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Menunggu Masuk</span>
        @endif
    </div>

    @if(isset($securityShifts[$attendance?->shift]))
        <p class="mb-3 text-xs text-gray-600">
            Shift {{ $securityShifts[$attendance->shift]['label'] }} · {{ $attendance->date->format('d/m/Y') }}
        </p>
    @endif

    @if($attendance && $attendance->check_out_time)
        <div class="flex items-center gap-4">
            @if($attendance->check_out_photo)
                <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $attendance->check_out_photo]) }}" alt="Foto Pulang"
                    class="size-24 rounded-lg object-cover border-2 border-indigo-500 shadow-sm cursor-pointer hover:opacity-90"
                    data-original="{{ route('photo.preview', ['path' => $attendance->check_out_photo, 'original' => 1]) }}"
                    onclick="openPhotoModal(this.dataset.original, 'Foto Wajah Absen Pulang')">
            @endif
            <div class="space-y-1 text-sm">
                <div class="text-xs text-gray-500">Waktu Pulang:</div>
                <div class="text-xl font-bold text-gray-800">{{ Carbon\Carbon::parse($attendance->check_out_time)->format('H:i:s') }} WIB</div>
                <div class="text-xs text-gray-500">
                    Jarak ke Kantor: <span class="font-medium text-gray-700">{{ $attendance->check_out_distance ?? 0 }} meter</span>
                </div>
                <div class="text-xs text-emerald-600 font-medium flex items-center gap-1">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    Absen pulang tercatat
                </div>
            </div>
        </div>
    @elseif($attendance && $attendance->check_in_time && $user->role !== 'admin' && $activityCount < $minCheckoutActivities)
        <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Absen pulang memerlukan minimal {{ $minCheckoutActivities }} kegiatan Monev.</p>
            <p class="mt-1">{{ $activityCount }} dari {{ $minCheckoutActivities }} kegiatan wajib sudah tercatat.</p>
            @if(!$canCheckOut)
                <p class="mt-1">Absen pulang dibuka mulai pukul {{ $checkOutStartTime }} WIB.</p>
            @endif
            <a href="#monev-section" class="mt-2 inline-block font-semibold underline">Lihat kegiatan Monev</a>
        </div>
    @elseif($attendance && $attendance->check_in_time && !$canCheckOut)
        <div class="rounded-xl bg-gray-50 p-4 text-sm text-gray-600">
            <p class="font-semibold">Absen pulang dibuka mulai pukul {{ $checkOutStartTime }} WIB.</p>
            <p class="mt-1 text-xs">Muat ulang halaman setelah waktu tersebut untuk membuka form.</p>
        </div>
    @elseif($attendance && $attendance->check_in_time)
        {{-- Form Absen Pulang Kamera (Hanya Foto Wajah) --}}
        <div class="space-y-4">
            <p class="text-xs text-gray-600">{{ $schedule === 'wfa' && !$securityShifts ? 'Ambil foto wajah dan aktifkan GPS untuk absen pulang WFA.' : 'Ambil foto wajah pulang Anda di area kantor sebelum meninggalkan tempat tugas.' }}</p>

            <div class="relative bg-gray-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center border-2 border-gray-300">
                <video id="videoCheckOut" class="attendance-camera-video w-full h-full object-cover hidden" autoplay playsinline muted></video>
                <canvas id="canvasCheckOut" class="hidden"></canvas>
                <img id="previewCheckOut" class="hidden w-full h-full object-cover" />

                <div id="placeholderCheckOut" class="text-center p-4">
                    <svg class="size-12 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span class="text-xs text-gray-300 block">Kamera belum aktif. Klik tombol di bawah untuk mengambil foto pulang.</span>
                </div>

                <div id="guideCheckOut" class="hidden absolute inset-0 border-2 border-dashed border-white/60 m-6 rounded-2xl pointer-events-none flex items-center justify-center">
                    <span class="text-[11px] text-white/90 bg-black/50 px-2 py-0.5 rounded">Posisikan Wajah di Sini</span>
                </div>
            </div>

            {{-- Camera Actions Out --}}
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="attendance-camera-actions flex items-center gap-1.5">
                    <button type="button" id="btnStartCameraOut" onclick="initCamera('videoCheckOut', 'placeholderCheckOut', 'guideCheckOut', 'previewCheckOut', 'photoInputOut', 'btnSubmitOut')" class="btn-colorful px-3.5 py-2 bg-gradient-to-r from-purple-600 to-indigo-700 hover:from-purple-700 hover:to-indigo-800 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-1.5 active:scale-95 border-2 border-transparent">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                        Aktifkan Kamera
                    </button>
                    <button type="button" id="btnCaptureOut" onclick="takeSnapshot('videoCheckOut', 'canvasCheckOut', 'previewCheckOut', 'photoInputOut', 'btnSubmitOut', 'guideCheckOut')" class="btn-colorful px-4 py-2 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-bold rounded-xl shadow-md flex items-center gap-1.5 transition transform active:scale-95 border-2 border-transparent">
                        Ambil Foto
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs text-gray-600">
                <input type="checkbox" class="rounded border-gray-300" data-camera-correction="videoCheckOut">
                Koreksi jika tulisan di kamera terbalik
            </label>

            {{-- AWAL Form absen pulang --}}
            <form action="{{ route('attendance.checkout', [], false) }}" method="POST" id="formCheckOut">
                @csrf
                <input type="hidden" name="attendance_date" value="{{ $todayDate }}">
                <input type="hidden" name="attendance_id" value="{{ $attendance->id }}">
                <input type="hidden" name="latitude" id="latOut">
                <input type="hidden" name="longitude" id="lngOut">
                <input type="hidden" name="photo" id="photoInputOut">
                <button type="submit" id="btnSubmitOut" disabled class="btn-colorful w-full py-3 bg-gradient-to-r from-indigo-600 via-purple-600 to-indigo-700 hover:from-indigo-700 hover:to-purple-800 text-white text-sm font-bold rounded-xl shadow-lg transition flex items-center justify-center gap-2 transform active:scale-[0.99] disabled:cursor-not-allowed disabled:shadow-md border-2 border-transparent">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    Kirim Absen Pulang
                </button>
            </form>
            {{-- AKHIR Form absen pulang --}}
        </div>
    @else
        <div class="text-center py-12 text-gray-400 text-sm">
            <svg class="size-12 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="font-medium text-gray-600">Menunggu Absen Masuk</p>
            <p class="text-xs text-gray-400 mt-1">Anda harus melakukan absen masuk terlebih dahulu sebelum dapat mengambil absen pulang.</p>
        </div>
    @endif
</div>
