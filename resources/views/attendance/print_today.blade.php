{{-- AWAL Dokumen cetak kehadiran harian --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <meta name="sijarin-report-fingerprint" content="{{ $reportFingerprint }}">
    <link rel="icon" type="image/png" href="{{ asset('sijarin-icon.png') }}">
    @vite('resources/css/app.css')
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 11pt; }
            @page { margin: 1.5cm; }
        }
    </style>
</head>
<body class="print-report bg-white text-gray-900">
    <x-layouts.report-header
        heading="Laporan presensi dan aktivitas harian"
        :office="$office->office_name"
        :period="$todayFormatted . ' · Tenaga Non-ASN / PPNPN'"
        :back-url="route('dashboard')"
        back-label="Kembali ke Dashboard" />

    <div class="print-report-table">
        <table class="w-full border-collapse border border-gray-400 text-xs mb-8">
            <thead>
                <tr class="bg-gray-100 text-center font-bold">
                    <th class="border border-gray-400 p-2 w-8">No</th>
                    <th class="border border-gray-400 p-2">Nama Pegawai</th>
                    <th class="border border-gray-400 p-2 w-28">Jabatan / Role</th>
                    <th class="border border-gray-400 p-2 w-28">NIK</th>
                    <th class="border border-gray-400 p-2 w-16">Masuk</th>
                    <th class="border border-gray-400 p-2 w-16">Pulang</th>
                    <th class="border border-gray-400 p-2 w-36">Status Kehadiran</th>
                    <th class="border border-gray-400 p-2">Keterangan / Uraian Tugas / Alasan Izin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recap as $index => $row)
                    <tr>
                        <td class="border border-gray-400 p-2 text-center">{{ $index + 1 }}</td>
                        <td class="border border-gray-400 p-2 font-bold">{{ $row['name'] }}</td>
                        <td class="border border-gray-400 p-2 text-center font-semibold">{{ $row['role'] }}</td>
                        <td class="border border-gray-400 p-2 text-center">{{ $row['nik'] }}</td>
                        <td class="border border-gray-400 p-2 text-center font-medium">{{ $row['check_in'] }}</td>
                        <td class="border border-gray-400 p-2 text-center font-medium">{{ $row['check_out'] }}</td>
                        <td class="border border-gray-400 p-2 text-center font-semibold">
                            @if(str_contains($row['status'], 'Hadir'))
                                <span class="text-emerald-700">{{ $row['status'] }}</span>
                            @elseif(str_contains($row['status'], 'Izin'))
                                <span class="text-blue-700">{{ $row['status'] }}</span>
                            @elseif($row['status'] === 'Libur Kerja')
                                <span class="text-gray-700">{{ $row['status'] }}</span>
                            @else
                                <span class="text-red-700 font-bold">{{ $row['status'] }}</span>
                            @endif
                        </td>
                        <td class="border border-gray-400 p-2">
                            <div>{{ $row['keterangan'] }}</div>
                            @if(!empty($row['activities']) && $row['activities']->isNotEmpty())
                                <div class="mt-1.5 pt-1.5 border-t border-gray-200">
                                    <span class="font-bold underline block mb-1">Rincian Monev Kegiatan ({{ $row['activities']->count() }}):</span>
                                    <ol class="list-decimal list-inside space-y-1">
                                        @foreach($row['activities'] as $act)
                                            <li>
                                                <strong>[{{ substr($act->time, 0, 5) }}]</strong> {{ $act->activity_description }}
                                                @if($act->obstacle && $act->obstacle !== 'Tidak ada kendala')
                                                    <span class="italic text-gray-600">(Kendala: {{ $act->obstacle }})</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="border border-gray-400 p-4 text-center text-gray-500">
                            Tidak ada data pegawai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-layouts.report-footer
        :qr-svg="$qrSvg"
        :qr-reference="$qrReference"
        :date="$todayFormatted"
        :signer="auth()->user()->name"
        signer-role="Koordinator Pengelola Pegawai Non-ASN"
        approval-role="Pejabat Pembuat Komitmen / Kasubag Tata Usaha" />
</body>
</html>
{{-- AKHIR Dokumen cetak kehadiran harian --}}
