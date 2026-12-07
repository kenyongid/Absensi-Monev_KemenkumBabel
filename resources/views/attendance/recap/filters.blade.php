{{-- Filter Bar --}}
<div class="bg-white border rounded-xl p-4 shadow-sm mb-6">
    {{-- AWAL Form filter periode dan pegawai pada rekap --}}
    <form action="" method="GET" class="flex flex-wrap items-center gap-4">
        {{-- Filter Bulan --}}
        <div class="flex items-center gap-2">
            <label for="recap-month" class="text-xs font-semibold text-gray-700">Bulan</label>
            <select id="recap-month" name="month" class="text-sm border border-gray-300 rounded-lg p-2 bg-gray-50 focus:outline-none focus:ring-1 focus:ring-blue-500">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                        {{ Carbon\Carbon::create(null, $m, 1)->locale('id')->translatedFormat('F') }}
                    </option>
                @endfor
            </select>
        </div>

        {{-- Filter Tahun --}}
        <div class="flex items-center gap-2">
            <label for="recap-year" class="text-xs font-semibold text-gray-700">Tahun</label>
            <input id="recap-year" name="year" type="number" value="{{ $year }}" min="1900" max="9998" class="w-24 text-sm border border-gray-300 rounded-lg p-2 bg-gray-50" required>
        </div>

        {{-- Filter Pegawai (Admin & Supervisor / Kabag) --}}
        @if($canManageAll)
            <div class="flex items-center gap-2">
                <label for="recap-employee" class="text-xs font-semibold text-gray-700">Pegawai</label>
                <select id="recap-employee" name="user_id" class="text-sm border border-gray-300 rounded-lg p-2 bg-gray-50 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="">Semua Pegawai</option>
                    @foreach($employees as $empUser)
                        <option value="{{ $empUser->id }}" {{ $selectedUserId == $empUser->id ? 'selected' : '' }}>
                            {{ $empUser->name }} ({{ $empUser->employee?->role?->name ?? 'Non-ASN' }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- Filter Status --}}
        <div class="flex items-center gap-2">
            <label for="recap-status" class="text-xs font-semibold text-gray-700">Status kehadiran</label>
            <select id="recap-status" name="status" class="text-sm border border-gray-300 rounded-lg p-2 bg-gray-50 focus:outline-none focus:ring-1 focus:ring-blue-500">
                <option value="">Semua Status</option>
                <option value="hadir" {{ $statusFilter === 'hadir' ? 'selected' : '' }}>Hadir</option>
                <option value="terlambat" {{ $statusFilter === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                <option value="izin" {{ $statusFilter === 'izin' ? 'selected' : '' }}>Izin</option>
                <option value="sakit" {{ $statusFilter === 'sakit' ? 'selected' : '' }}>Sakit</option>
            </select>
        </div>

        <button type="submit" class="app-action">Tampilkan rekap</button>
    </form>
    {{-- AKHIR Form filter periode dan pegawai pada rekap --}}
</div>
