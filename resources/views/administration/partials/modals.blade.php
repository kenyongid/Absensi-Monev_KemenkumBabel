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

{{-- Reject Modal (Fixed Closing) --}}
<div id="rejectModal" style="display: none;" class="fixed inset-0 bg-black/60 z-[110] items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl relative" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-lg font-bold text-gray-800">Tolak Pengajuan Izin</h3>
            <button type="button" onclick="closeRejectModal()" class="text-gray-400 hover:text-gray-700 text-2xl font-bold w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition">&times;</button>
        </div>
        <p class="text-xs text-gray-500 mb-4">Berikan alasan penolakan izin yang akan disampaikan kepada pegawai non-ASN.</p>

        <form id="rejectForm" method="POST" action="">
            @csrf
            <div class="mb-4">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Alasan Penolakan <span class="text-red-500">*</span></label>
                <textarea name="approver_note" id="approver_note" rows="3" required
                    class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-2 focus:ring-red-400 focus:outline-none"
                    placeholder="Contoh: Jadwal jaga pengamanan sedang kekurangan personel, mohon ajukan di tanggal lain..."></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeRejectModal()"
                    class="px-4 py-2 border rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100 transition">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold shadow transition">
                    Kirim Penolakan
                </button>
            </div>
        </form>
    </div>
</div>
