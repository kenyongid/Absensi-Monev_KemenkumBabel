{{-- Box Absen Masuk --}}
<div class="bg-white border rounded-xl p-5 shadow-sm relative overflow-hidden">
    <div class="flex items-center justify-between mb-4 border-b pb-3">
        <div class="flex items-center gap-2">
            <span class="p-2 rounded-lg bg-green-50 text-green-600">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
            </span>
            <h3 class="font-bold text-gray-800">Absen masuk</h3>
        </div>
        @if($attendance && $attendance->check_in_time)
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $attendance->check_in_status === 'tepat_waktu' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                {{ $attendance->check_in_status === 'tepat_waktu' ? 'Tepat Waktu' : 'Terlambat' }}
            </span>
        @else
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Belum Masuk</span>
        @endif
    </div>

    @if($attendance && $attendance->check_in_time)
        <div class="flex items-center gap-4">
            @if($attendance->check_in_photo)
                <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $attendance->check_in_photo]) }}" alt="Foto Masuk"
                    class="size-24 rounded-lg object-cover border-2 border-green-500 shadow-sm cursor-pointer hover:opacity-90"
                    data-original="{{ route('photo.preview', ['path' => $attendance->check_in_photo, 'original' => 1]) }}"
                    onclick="openPhotoModal(this.dataset.original, 'Foto Wajah Absen Masuk')">
            @endif
            <div class="space-y-1 text-sm">
                <div class="text-xs text-gray-500">Waktu Masuk:</div>
                <div class="text-xl font-bold text-gray-800">{{ Carbon\Carbon::parse($attendance->check_in_time)->format('H:i:s') }} WIB</div>
                @if(isset($securityShifts[$attendance->shift]))
                    <div class="text-xs text-gray-500">Shift {{ $securityShifts[$attendance->shift]['label'] }}</div>
                @endif
                <div class="text-xs text-gray-500">
                    Jarak ke Kantor: <span class="font-medium text-gray-700">{{ $attendance->check_in_distance ?? 0 }} meter</span>
                </div>
                <div class="text-xs text-green-600 font-medium flex items-center gap-1">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    Absen masuk tercatat
                </div>
            </div>
        </div>
    @elseif(!$canCheckIn)
        <p class="rounded-lg bg-blue-50 p-3 text-sm text-blue-900">Absen masuk dibuka pukul {{ $checkInStartTime }} WIB. Muat ulang halaman setelah jam buka.</p>
    @else
        {{-- Form Absen Masuk Kamera --}}
        <div class="space-y-4">
            <p class="text-xs text-gray-600">Aktifkan kamera, posisikan wajah di tengah, lalu ambil foto.</p>

            {{-- Camera Area --}}
            <div class="relative bg-gray-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center border-2 border-gray-300">
                <video id="videoCheckIn" class="attendance-camera-video w-full h-full object-cover hidden" autoplay playsinline muted></video>
                <canvas id="canvasCheckIn" class="hidden"></canvas>
                <img id="previewCheckIn" class="hidden w-full h-full object-cover" />

                {{-- Initial Placeholder --}}
                <div id="placeholderCheckIn" class="text-center p-4">
                    <svg class="size-12 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span class="text-xs text-gray-300 block">Kamera belum aktif. Klik tombol di bawah untuk mengambil foto.</span>
                </div>

                {{-- Camera Frame Guide --}}
                <div id="guideCheckIn" class="hidden absolute inset-0 border-2 border-dashed border-white/60 m-6 rounded-2xl pointer-events-none flex items-center justify-center">
                    <span class="text-[11px] text-white/90 bg-black/50 px-2 py-0.5 rounded">Posisikan Wajah di Sini</span>
                </div>
            </div>

            {{-- Camera Action Buttons --}}
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="attendance-camera-actions flex items-center gap-1.5">
                    <button type="button" id="btnStartCameraIn" onclick="initCamera('videoCheckIn', 'placeholderCheckIn', 'guideCheckIn', 'previewCheckIn', 'photoInputIn', 'btnSubmitIn')" class="btn-colorful px-3.5 py-2 bg-gradient-to-r from-indigo-600 to-blue-700 hover:from-indigo-700 hover:to-blue-800 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-1.5 active:scale-95 border-2 border-transparent">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                        Aktifkan Kamera
                    </button>
                    <button type="button" id="btnCaptureIn" onclick="takeSnapshot('videoCheckIn', 'canvasCheckIn', 'previewCheckIn', 'photoInputIn', 'btnSubmitIn', 'guideCheckIn')" class="btn-colorful px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-bold rounded-xl shadow-md flex items-center gap-1.5 transition transform active:scale-95 border-2 border-transparent">
                        Ambil Foto
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs text-gray-600">
                <input type="checkbox" class="rounded border-gray-300" data-camera-correction="videoCheckIn">
                Koreksi jika tulisan di kamera terbalik
            </label>

            {{-- AWAL Form absen masuk --}}
            <form action="{{ route('attendance.checkin', [], false) }}" method="POST" id="formCheckIn">
                @csrf
                <input type="hidden" name="attendance_date" value="{{ $todayDate }}">
                @if($securityShifts)
                    <div id="shiftFallback" hidden>
                        <label for="securityShift" class="block text-sm font-semibold">Shift Satpam</label>
                        <select id="securityShift" name="shift" class="attendance-shift-select" disabled>
                            <option value="">Pilih shift</option>
                            @foreach($securityShifts as $key => $shift)
                                <option value="{{ $key }}">{{ $shift['label'] }} ({{ $shift['start'] }}–{{ $shift['end'] }} WIB)</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <input type="hidden" name="latitude" id="latIn">
                <input type="hidden" name="longitude" id="lngIn">
                <input type="hidden" name="photo" id="photoInputIn">
                <button type="submit" id="btnSubmitIn" disabled class="btn-colorful w-full py-3 bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white text-sm font-bold rounded-xl shadow-lg transition flex items-center justify-center gap-2 transform active:scale-[0.99] disabled:cursor-not-allowed disabled:shadow-md border-2 border-transparent">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    Kirim Absen Masuk
                </button>
            </form>
            {{-- AKHIR Form absen masuk --}}
        </div>
    @endif
</div>
