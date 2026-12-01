{{-- Modal Pratinjau Foto --}}
<div id="dashPhotoModal" style="display: none;" class="fixed inset-0 bg-black/80 z-[110] items-center justify-center p-4">
    <div class="bg-white rounded-2xl overflow-hidden max-w-xl w-full shadow-2xl relative">
        <div class="p-4 border-b flex justify-between items-center bg-gray-50">
            <h4 id="dashPhotoTitle" class="text-sm font-bold text-gray-800">Pratinjau Foto</h4>
            <button type="button" onclick="closeDashboardPhoto()" class="text-gray-400 hover:text-gray-700 text-2xl font-bold w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-200 transition">&times;</button>
        </div>
        <div class="p-4 flex justify-center bg-black">
            <img id="dashPhotoImg" src="" class="max-h-[70vh] object-contain rounded">
        </div>
        <div class="p-3 bg-gray-50 border-t flex justify-end">
            <button type="button" onclick="closeDashboardPhoto()" class="btn-colorful px-4 py-2 bg-gradient-to-r from-gray-700 to-gray-800 text-white text-xs font-bold rounded-xl transition shadow">
                Tutup
            </button>
        </div>
    </div>
</div>
