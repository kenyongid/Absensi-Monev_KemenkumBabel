<x-layouts.metrics :values="[
    'Total tercatat' => $stats['total'],
    'Tepat waktu' => $stats['tepat_waktu'],
    'Terlambat' => $stats['terlambat'],
    'Izin atau cuti' => $stats['izin'],
    'Sakit' => $stats['sakit'],
    'Kegiatan Monev' => $activities->total(),
]" />
