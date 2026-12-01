<section class="mt-6 bg-white border rounded-xl overflow-hidden shadow-sm" id="rekap-monev">
    <div class="p-4">
        <h2 class="text-base font-bold text-gray-800">Aktivitas Monev bulanan</h2>
        <p class="text-xs text-gray-600 mt-1">Daftar aktivitas mengikuti periode dan pegawai yang dipilih.</p>
    </div>
    <div class="overflow-x-auto">
        @include('attendance.monthly-activities')
    </div>
    @if($activities->hasPages())
        <div class="p-4 border-t">
            {{ $activities->withQueryString()->fragment('rekap-monev')->links() }}
        </div>
    @endif
</section>
