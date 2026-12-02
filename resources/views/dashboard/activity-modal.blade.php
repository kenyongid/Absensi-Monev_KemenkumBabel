{{-- Modal Daftar Kegiatan Monev Pegawai (Admin View) --}}
<div id="employeeActivitiesModal" style="display: none;" class="fixed inset-0 bg-black/60 z-[100] items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl overflow-y-auto max-h-[85vh] relative" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b mb-4">
            <div>
                <h3 id="actModalEmployeeName" class="text-base font-bold text-gray-800">Daftar Kegiatan Monev Pegawai</h3>
                <p id="actModalCount" class="text-xs text-indigo-600 font-semibold mt-0.5"></p>
            </div>
            <button type="button" onclick="closeEmployeeActivities()" class="text-gray-400 hover:text-gray-700 text-2xl font-bold w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition">&times;</button>
        </div>

        <div id="actModalContent" data-photo-base="{{ url('photo-preview') }}" class="space-y-3"></div>

        <div class="mt-6 pt-3 border-t flex justify-end">
            <button type="button" onclick="closeEmployeeActivities()" class="btn-colorful px-5 py-2 bg-gradient-to-r from-gray-700 to-gray-800 hover:from-gray-800 hover:to-gray-900 rounded-xl text-xs font-bold text-white transition shadow">
                Tutup
            </button>
        </div>
    </div>
</div>
