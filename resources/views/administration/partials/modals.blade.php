{{-- Modal Preview Surat Sakit / Foto Lampiran (Fixed Closing) --}}
<div id="suratModal" style="display: none;" class="fixed inset-0 bg-black/80 z-[100] items-center justify-center p-4">
    <div class="bg-white rounded-2xl overflow-hidden max-w-2xl w-full shadow-2xl relative" onclick="event.stopPropagation()">
        <div class="p-4 border-b flex justify-between items-center bg-gray-50">
            <h4 id="suratModalTitle" class="text-sm font-bold text-gray-800">Bukti Foto Surat Keterangan Sakit</h4>
            <button type="button" onclick="closeSuratModal()" class="text-gray-400 hover:text-gray-700 text-2xl font-bold w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition">&times;</button>
        </div>
        <div class="p-4 flex justify-center bg-black">
            <img id="suratModalImg" src="" class="max-h-[75vh] object-contain rounded">
        </div>
        <div class="p-3 bg-gray-50 border-t flex justify-between items-center">
            <span class="text-xs text-gray-500">Bukti otentik surat keterangan dokter yang diunggah pegawai.</span>
            <div class="flex items-center gap-2">
                <a id="suratDownloadBtn" href="" target="_blank" class="btn-colorful px-4 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition">
                    Buka Ukuran Asli
                </a>
                <button type="button" onclick="closeSuratModal()" class="btn-colorful px-4 py-1.5 bg-gradient-to-r from-gray-700 to-gray-800 text-white rounded-xl text-xs font-bold transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<dialog id="rejectModal" aria-labelledby="reject-modal-title" aria-describedby="reject-modal-description"
    class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-black/60">
    <header class="border-b border-rose-100 bg-rose-50 px-5 py-4">
        <h3 id="reject-modal-title" class="flex items-center gap-2 font-bold text-rose-950">
            <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
            Tolak pengajuan izin atau cuti
        </h3>
        <p id="reject-modal-description" class="mt-1 text-sm text-slate-700">Alasan penolakan akan ditampilkan kepada pegawai.</p>
    </header>

    {{-- AWAL Form penolakan dan alasan wajib --}}
    <form id="rejectForm" method="POST" class="p-5">
        @csrf
        <label for="approver_note" class="mb-1 block text-sm font-semibold text-slate-800">Alasan penolakan</label>
        <textarea name="approver_note" id="approver_note" rows="4" maxlength="255" required autofocus
            class="w-full rounded-xl border border-slate-300 p-3 text-sm focus:border-rose-500"
            placeholder="Tuliskan alasan penolakan..."></textarea>
        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <button type="button" onclick="closeRejectModal()" class="app-action app-action-secondary">Batal</button>
            <button type="submit" class="app-action app-action-danger">
                Kirim penolakan
            </button>
        </div>
    </form>
    {{-- AKHIR Form penolakan dan alasan wajib --}}
</dialog>
