{{-- Lokasi Kantor Info Card --}}
<div class="bg-white border rounded-xl p-4 shadow-sm mb-6 flex flex-col md:flex-row items-center justify-between gap-4">
    <div class="flex items-center gap-3">
        <div class="size-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
            <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-gray-800">{{ $office->office_name }}</h4>
            <p class="text-xs text-gray-500">
                @if($schedule === 'wfa' && !$securityShifts)
                    Jumat WFA · Foto dan GPS diperlukan · Radius kantor tidak berlaku ·
                @else
                    Radius kantor {{ $office->radius_meters }} meter ·
                @endif
                @if($securityShifts)
                    Jam masuk dan pulang mengikuti shift Satpam.
                @else
                    Masuk mulai {{ $checkInStartTime }} WIB ·
                    Tepat waktu sampai {{ substr($office->check_in_end, 0, 5) }} WIB ·
                    Pulang mulai {{ $checkOutStartTime }} WIB
                @endif
            </p>
        </div>
    </div>
    <div id="locationStatusBadge" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 text-gray-600">
        <span class="size-2 rounded-full bg-gray-400"></span>
        <span>Mendeteksi Lokasi GPS Anda...</span>
    </div>
</div>
