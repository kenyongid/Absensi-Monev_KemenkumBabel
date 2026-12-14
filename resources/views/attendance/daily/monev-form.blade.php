{{-- Form Pengisian Kegiatan Baru (Tampil jika masih bisa mengisi) --}}
@if($canSubmitMonev)
    <div class="bg-gradient-to-br from-indigo-50/50 to-blue-50/30 rounded-2xl border border-indigo-100 p-5 mb-8">
        <h3 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2">
            <span class="size-6 rounded-lg bg-indigo-600 text-white text-xs flex items-center justify-center font-bold">
                +
            </span>
            Tambah Catatan Kegiatan #{{ $activityCount + 1 }} dari 10:
        </h3>

        {{-- AWAL Form pengisian Monev --}}
        <form id="monev-form" action="{{ route('attendance.monev.store', [], false) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Uraian Aktivitas --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        1. Uraian Aktivitas / Tugas Pekerjaan <span class="text-red-500">*</span>
                    </label>
                    <textarea name="activity_description" rows="3" required
                        class="w-full border border-gray-300 rounded-lg p-2.5 text-xs bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        placeholder="Contoh: Melakukan pengecekan dan patroli keamanan di area gerbang utama dan pos piket...">{{ old('activity_description') }}</textarea>
                    @error('activity_description')
                        <span class="text-xs text-red-600">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Kendala yang Dihadapi --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        2. Kendala yang Dihadapi (Opsional)
                    </label>
                    <textarea name="obstacle" rows="3"
                        class="w-full border border-gray-300 rounded-lg p-2.5 text-xs bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        placeholder="Tuliskan kendala / hambatan jika ada (contoh: Lampu pos 2 redup / cuaca hujan lebat)...">{{ old('obstacle') }}</textarea>
                    @error('obstacle')
                        <span class="text-xs text-red-600">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            {{-- Bukti Foto Kegiatan (Maks 3 Foto) --}}
            <div>
                <p class="mb-1 text-xs font-semibold text-gray-700">3. Bukti Foto Kegiatan (Opsional, maksimal 3 foto)</p>
                <div class="rounded-xl border border-indigo-100 bg-white p-3">
                    <video id="monev-camera" autoplay playsinline muted hidden
                        class="attendance-camera-video mb-3 max-h-80 w-full rounded-lg bg-slate-900 object-contain"></video>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="monev-camera-toggle" class="app-action app-action-secondary">Buka kamera</button>
                        <button type="button" id="monev-camera-switch" class="app-action app-action-secondary" hidden>Ganti kamera</button>
                        <button type="button" id="monev-camera-correct" class="app-action app-action-secondary" aria-pressed="false" hidden>Koreksi cermin</button>
                        <button type="button" id="monev-camera-capture" class="app-action" hidden disabled>Ambil foto</button>
                    </div>
                    <p id="monev-camera-status" role="status" class="mt-2 text-xs text-slate-700"></p>
                    <div id="monev-photo-previews" class="flex flex-wrap gap-2"></div>
                </div>
                @error('activity_photos')
                    <span class="text-xs text-red-600">{{ $message }}</span>
                @enderror
                @foreach($errors->get('activity_photos.*') as $messages)
                    @foreach($messages as $message)
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @endforeach
                @endforeach
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit"
                    class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition flex items-center gap-1.5 transform active:scale-95">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    Simpan Kegiatan #{{ $activityCount + 1 }}
                </button>
            </div>
        </form>
        {{-- AKHIR Form pengisian Monev --}}
    </div>
@endif
