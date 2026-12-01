{{-- Monev Detail Modal (Fixed Closing) --}}
<div id="monevModal" style="display: none;" class="fixed inset-0 bg-black/60 z-[100] items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl overflow-y-auto max-h-[90vh] relative" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b mb-4">
            <div>
                <h3 id="mPegawaiName" class="text-lg font-bold text-gray-800">Detail Monev & Laporan Aktivitas</h3>
                <p id="mPegawaiRole" class="text-xs text-gray-500"></p>
            </div>
            <button type="button" onclick="closeMonevModal()" class="text-gray-400 hover:text-gray-700 text-2xl font-bold w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition">&times;</button>
        </div>

        <div class="space-y-4 text-sm">
            {{-- Info Tanggal & Waktu --}}
            <div class="grid grid-cols-2 gap-3 bg-gray-50 p-3 rounded-lg border text-xs">
                <div>
                    <span class="text-gray-500">Tanggal Pelaksanaan:</span>
                    <div id="mDate" class="font-semibold text-gray-800 mt-0.5"></div>
                </div>
                <div>
                    <span class="text-gray-500">Jam Masuk / Jam Pulang:</span>
                    <div id="mTimes" class="font-semibold text-gray-800 mt-0.5"></div>
                </div>
            </div>

            {{-- Total Monev Count Banner --}}
            <div class="flex items-center justify-between p-3 bg-indigo-50 border border-indigo-200 rounded-xl">
                <span class="text-xs font-bold text-indigo-900">Total Kegiatan yang Dilaporkan:</span>
                <span id="mTotalActivities" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-600 text-white">0 Kegiatan</span>
            </div>

            {{-- Container Semua Kegiatan (Maks 10) --}}
            <div id="mActivitiesList" class="space-y-3"></div>
        </div>

        <div class="mt-6 pt-4 border-t flex justify-end">
            <button type="button" onclick="closeMonevModal()" class="btn-colorful px-5 py-2 bg-gradient-to-r from-gray-700 to-gray-800 hover:from-gray-800 hover:to-gray-900 rounded-xl text-xs font-bold text-white shadow-md transition border border-transparent">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- Photo Modal Preview (Fixed Closing) --}}
<div id="photoModal" style="display: none;" class="fixed inset-0 bg-black/80 z-[110] items-center justify-center p-4">
    <div class="bg-white rounded-2xl overflow-hidden max-w-lg w-full shadow-2xl relative" onclick="event.stopPropagation()">
        <div class="p-3.5 border-b flex justify-between items-center bg-gray-50">
            <h4 id="photoModalTitle" class="text-sm font-bold text-gray-800">Preview Foto</h4>
            <button type="button" onclick="closePhotoModal()" class="text-gray-400 hover:text-gray-700 text-2xl font-bold w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition">&times;</button>
        </div>
        <div class="p-4 flex justify-center bg-black">
            <img id="photoModalImg" src="" class="max-h-[75vh] object-contain rounded">
        </div>
        <div class="p-3 bg-gray-50 border-t flex justify-end">
            <button type="button" onclick="closePhotoModal()" class="btn-colorful px-5 py-2 bg-gradient-to-r from-gray-700 to-gray-800 hover:from-gray-800 hover:to-gray-900 text-white text-xs font-bold rounded-xl shadow-md transition border border-transparent">
                Tutup
            </button>
        </div>
    </div>
</div>
