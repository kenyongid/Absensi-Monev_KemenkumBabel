{{-- Header Banner --}}
<div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-900 text-white rounded-2xl p-6 shadow-xl mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">Aktivitas & Kehadiran Pegawai Hari Ini</h1>
        <p class="text-blue-200 text-sm mt-1.5 flex items-center gap-2 flex-wrap">
            <span>Hari / Tanggal: <strong class="text-white">{{ $today }}</strong></span>
            <span>&bull;</span>
            <span>Lokasi Kantor: <strong class="text-yellow-300">{{ $office->office_name }}</strong></span>
        </p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('dashboard.printToday') }}" target="_blank"
            class="btn-colorful px-5 py-2.5 bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white rounded-xl text-sm font-bold shadow-lg flex items-center gap-2 transition transform active:scale-95 border-2 border-transparent">
            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Cetak hari ini
        </a>
    </div>
</div>

<form method="GET" action="{{ route('attendance.print') }}" target="_blank"
    class="dashboard-print-form bg-white border border-blue-200 rounded-xl p-4 mb-6">
    <h2 class="font-bold text-gray-900">Cetak rekap kehadiran &amp; Monev</h2>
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
    <button type="submit" class="app-action">Buka laporan cetak</button>
</form>

<figure class="attendance-chart" data-attendance-chart data-url="{{ route('dashboard') }}">
    <figcaption class="attendance-chart-heading">
        <div>
            <h2>Status kehadiran hari ini</h2>
            <p data-chart-status>Pembaruan otomatis setiap 30 detik</p>
        </div>
        <div class="attendance-chart-totals">
            <span><strong data-chart-value="total_karyawan">{{ $stats['total_karyawan'] }}</strong> pegawai</span>
            <span><strong data-chart-value="total_monev_kegiatan">{{ $stats['total_monev_kegiatan'] }}</strong> kegiatan Monev</span>
        </div>
    </figcaption>
    @foreach([
        'total_tepat_waktu' => 'Tepat waktu',
        'total_telat' => 'Terlambat',
        'total_sakit' => 'Sakit',
        'total_izin' => 'Izin atau cuti',
        'total_tanpa_keterangan' => 'Tanpa keterangan',
    ] as $key => $label)
        <div class="attendance-chart-row">
            <span id="chart-{{ $key }}">{{ $label }}</span>
            <meter aria-labelledby="chart-{{ $key }}" data-chart-meter="{{ $key }}"
                min="0" max="{{ max(1, $stats['total_karyawan']) }}" value="{{ $stats[$key] }}"></meter>
            <strong data-chart-value="{{ $key }}">{{ $stats[$key] }}</strong>
        </div>
    @endforeach
</figure>

