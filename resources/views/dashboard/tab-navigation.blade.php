<div class="dashboard-tabs" aria-label="Filter status pegawai" role="group">
    @foreach([
        'semua' => 'Semua pegawai',
        'masuk' => 'Hadir',
        'telat' => 'Terlambat',
        'sakit' => 'Sakit',
        'izin' => 'Izin / cuti',
        'alpha' => 'Tanpa keterangan',
        'monev' => 'Kegiatan Monev',
    ] as $tab => $label)
        <button type="button" onclick="switchTab('tab-{{ $tab }}')" data-dashboard-tab
            aria-controls="tab-{{ $tab }}" aria-pressed="{{ $tab === 'semua' ? 'true' : 'false' }}">
            {{ $label }}
        </button>
    @endforeach
</div>
