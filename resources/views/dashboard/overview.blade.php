<div class="dashboard-overview">
    <section class="dashboard-overview-card" aria-labelledby="attendance-summary-title"
        @if($todayDate === $currentDate) data-attendance-summary data-url="{{ route('dashboard', ['date' => $todayDate]) }}" @endif>
        <h2 id="attendance-summary-title" class="text-lg font-bold text-gray-900">{{ $todayDate === $currentDate ? 'Kehadiran hari ini' : 'Kehadiran harian' }}</h2>
        <p class="mt-1 text-sm text-gray-600" data-attendance-status>{{ $todayDate === $currentDate ? 'Pembaruan otomatis setiap 30 detik' : $today }}</p>
        <dl class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach([
                'total_karyawan' => 'Total pegawai',
                'total_tepat_waktu' => 'Tepat waktu',
                'total_telat' => 'Terlambat',
                'total_sakit' => 'Sakit',
                'total_izin' => 'Izin atau cuti',
                'total_tanpa_keterangan' => 'Tanpa keterangan',
                'total_monev_kegiatan' => 'Kegiatan Monev',
            ] as $key => $label)
                <div class="rounded-lg border border-slate-200 bg-white p-3">
                    <dt class="text-sm text-slate-600">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-bold tabular-nums text-blue-950" data-attendance-value="{{ $key }}">{{ $stats[$key] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- AWAL Form cetak rekap presensi dan Monev --}}
    <form method="GET" action="{{ route('attendance.print') }}" target="_blank" rel="noopener"
        class="dashboard-overview-card dashboard-print-form">
        <h2 class="text-lg font-bold text-gray-900">Cetak rekap kehadiran &amp; Monev</h2>
        <div>
            <label for="dashboard-print-month">Periode</label>
            <select id="dashboard-print-month" name="month">
                <option value="all">Setahun penuh</option>
                @foreach(range(1, 12) as $month)
                    <option value="{{ $month }}" @selected($month === (int) substr($todayDate, 5, 2))>
                        {{ \Carbon\Carbon::create(2000, $month, 1)->locale('id')->translatedFormat('F') }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="dashboard-print-year">Tahun</label>
            <input id="dashboard-print-year" type="number" name="year" min="1900" max="9998"
                value="{{ substr($todayDate, 0, 4) }}" required>
        </div>
        <div class="dashboard-print-role">
            <label for="dashboard-print-role">Divisi</label>
            <select id="dashboard-print-role" name="role_id">
                <option value="">Semua divisi</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="app-action">Buka laporan cetak</button>
    </form>
    {{-- AKHIR Form cetak rekap presensi dan Monev --}}
</div>
