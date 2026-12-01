{{-- Form Pengisian Kegiatan Baru (Tampil jika masih bisa mengisi) --}}
@if($canSubmitMonev)
    <div class="bg-gradient-to-br from-indigo-50/50 to-blue-50/30 rounded-2xl border border-indigo-100 p-5 mb-8">
        <h3 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2">
            <span class="size-6 rounded-lg bg-indigo-600 text-white text-xs flex items-center justify-center font-bold">
                +
            </span>
            Tambah Catatan Kegiatan #{{ $activityCount + 1 }} dari 10:
        </h3>

        <form action="{{ route('attendance.monev.store', [], false) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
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
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    3. Bukti Foto Kegiatan (Maksimal 3 Foto)
                </label>
                <input type="file" name="activity_photos[]" multiple accept="image/*"
                    onchange="previewMonevPhotos(this)"
                    class="w-full border border-gray-300 rounded-xl p-2 text-xs bg-white focus:outline-none file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 file:shadow-sm file:cursor-pointer">
                <p class="text-[11px] text-gray-500 mt-1">Dapat memilih 1 hingga 3 foto dokumentasi pekerjaan (JPG, PNG, max 3MB).</p>

                {{-- Container Preview Foto --}}
                <div id="monevPhotosPreview" class="flex gap-2 mt-2"></div>
                @error('activity_photos')
                    <span class="text-xs text-red-600">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit"
                    class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition flex items-center gap-1.5 transform active:scale-95">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    Simpan Kegiatan #{{ $activityCount + 1 }}
                </button>
            </div>
        </form>
    </div>
@endif
