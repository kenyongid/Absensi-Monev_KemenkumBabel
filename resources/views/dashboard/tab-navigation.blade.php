{{-- AWAL Filter status dan divisi pada Ringkasan --}}
<div class="dashboard-table-filters">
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
    <div id="dashboard-division-filter" class="flex flex-wrap items-center gap-2">
        <label for="dashboard-division" class="text-sm font-semibold text-slate-700">Divisi</label>
        <select id="dashboard-division" class="table-filter px-3 py-1.5 text-sm">
            <option value="">Semua divisi</option>
            @foreach($attendanceDivisions as $division)
                <option value="{{ $division->id }}">{{ $division->name }}</option>
            @endforeach
            @if($hasUnassignedDivision)
                <option value="unassigned">Belum ditetapkan</option>
            @endif
        </select>
    </div>
</div>
{{-- AKHIR Filter status dan divisi pada Ringkasan --}}
