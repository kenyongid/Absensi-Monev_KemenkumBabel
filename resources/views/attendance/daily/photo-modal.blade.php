{{-- Image Preview Modal (Fixed Closing) --}}
<div id="photoModal" style="display: none;" class="fixed inset-0 bg-black/80 z-[100] items-center justify-center p-4">
    <div class="bg-white rounded-2xl overflow-hidden max-w-lg w-full shadow-2xl relative" onclick="event.stopPropagation()">
        <div class="p-3.5 border-b flex justify-between items-center bg-gray-50">
            <h4 id="photoModalTitle" class="text-sm font-bold text-gray-800">Preview Foto</h4>
            <button type="button" onclick="closePhotoModal()" class="text-gray-400 hover:text-gray-700 text-2xl font-bold w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-200 transition">&times;</button>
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
