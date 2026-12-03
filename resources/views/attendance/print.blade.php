<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('kemenkum.png') }}">
    @vite('resources/css/app.css')
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 11pt; }
            @page { margin: 1.5cm; }
        }
    </style>
</head>
<body class="bg-white text-gray-900 p-8">
    <div class="no-print mb-6 flex justify-between items-center bg-gray-100 p-4 rounded-lg">
        <a href="{{ $yearly ? route('dashboard') : route('attendance.recap', ['month' => $month, 'year' => $year, 'user_id' => $selectedUserId, 'status' => $statusFilter]) }}"
            class="text-sm font-semibold text-blue-600 hover:underline">&larr; {{ $yearly ? 'Kembali ke Dashboard' : 'Kembali ke Rekap' }}</a>
        <button onclick="window.print()" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold shadow hover:bg-blue-700">
            Cetak / Simpan PDF
        </button>
    </div>

    <!-- Kop Surat Instansi / Non-ASN -->
    <div class="border-b-2 border-gray-800 pb-4 mb-6 text-center">
        <img src="{{ asset('kemenkum.png') }}" alt="Logo Kementerian Hukum" width="64" height="64"
            class="mx-auto mb-3 h-16 w-16 object-contain">
        <h2 class="text-xl font-bold tracking-wide uppercase">PEMERINTAH REPUBLIK INDONESIA</h2>
        <h3 class="text-lg font-bold tracking-wider uppercase">LAPORAN REKAPITULASI PRESENSI & MONITORING EVALUASI (MONEV)</h3>
        <p class="text-xs font-semibold tracking-wide">{{ config('app.name') }}</p>
        <h4 class="text-sm font-semibold text-gray-700 uppercase">TENAGA NON-ASN / PPNPN TAHUN {{ $year }}</h4>
        <p class="text-xs text-gray-500 mt-1">Periode {{ $monthName }} · {{ $office->office_name }}</p>
        @if($selectedRole)
            <p class="text-xs text-gray-500 mt-1">Jabatan {{ $selectedRole->name }}</p>
        @endif
        <p class="text-xs text-gray-500 mt-1">{{ count($daysOff) }} hari libur kerja dalam periode ini.</p>
    </div>

    @if($targetUser)
        <div class="mb-4 text-xs space-y-1">
            <div class="grid grid-cols-4 max-w-md">
                <span class="font-semibold text-gray-700">Nama Pegawai</span>
                <span class="col-span-3">: {{ $targetUser->name }}</span>
                <span class="font-semibold text-gray-700">Jabatan / Role</span>
                <span class="col-span-3">: {{ $targetUser->employee?->role?->name ?? 'Tenaga Non-ASN' }}</span>
                @if(auth()->user()->role !== 'outsourcing')
                    <span class="font-semibold text-gray-700">NIK / ID</span>
                    <span class="col-span-3">: {{ $targetUser->employee?->nik ?? '-' }}</span>
                @endif
            </div>
        </div>
    @endif

    <h3 class="mb-2 text-base font-bold">Catatan kehadiran dan kegiatan Monev</h3>
    @if($statusFilter)
        <p class="mb-2 text-xs">Status kehadiran · {{ ucfirst($statusFilter) }}</p>
    @endif
    <table class="mb-8 w-full border-collapse border border-gray-400 text-xs">
        <thead class="bg-gray-100">
            <tr>
                <th scope="col" class="border border-gray-400 p-2">No</th>
                <th scope="col" class="border border-gray-400 p-2">Tanggal</th>
                @if(!$targetUser)
                    <th scope="col" class="border border-gray-400 p-2 text-left">Pegawai</th>
                @endif
                <th scope="col" class="border border-gray-400 p-2">Masuk</th>
                <th scope="col" class="border border-gray-400 p-2">Pulang</th>
                <th scope="col" class="border border-gray-400 p-2">Status</th>
                <th scope="col" class="w-2/5 border border-gray-400 p-2 text-left">Kegiatan Monev</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php($attendance = $row['attendance'])
                <tr class="align-top">
                    <td class="border border-gray-400 p-2 text-center">{{ $loop->iteration }}</td>
                    <td class="whitespace-nowrap border border-gray-400 p-2 text-center">{{ $row['date']->format('d/m/Y') }}</td>
                    @if(!$targetUser)
                        <td class="border border-gray-400 p-2 font-medium">{{ $row['user']?->name ?? '—' }}</td>
                    @endif
                    <td class="border border-gray-400 p-2 text-center">{{ $attendance?->check_in_time ? substr($attendance->check_in_time, 0, 5) : '—' }}</td>
                    <td class="border border-gray-400 p-2 text-center">{{ $attendance?->check_out_time ? substr($attendance->check_out_time, 0, 5) : '—' }}</td>
                    <td class="border border-gray-400 p-2 text-center">{{ $attendance ? ucfirst($attendance->status) : '—' }}</td>
                    <td class="border border-gray-400 p-2 [overflow-wrap:anywhere]">
                        @if($row['activities']->isEmpty())
                            —
                        @else
                            <ol class="list-decimal space-y-2 pl-4">
                                @foreach($row['activities'] as $activity)
                                    <li>
                                        @if($activity->time)
                                            <strong>{{ substr($activity->time, 0, 5) }} WIB</strong>
                                        @endif
                                        <div class="whitespace-pre-line">{{ $activity->activity_description }}</div>
                                        @if($activity->obstacle && $activity->obstacle !== 'Tidak ada kendala')
                                            <div><strong>Kendala</strong> {{ $activity->obstacle }}</div>
                                        @endif
                                        @if($activity->photos)
                                            <div>{{ count($activity->photos) }} foto dokumentasi</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $targetUser ? 6 : 7 }}" class="border border-gray-400 p-4 text-center text-gray-500">
                        Tidak ada data kehadiran atau Monev pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Tanda Tangan Pengesahan dengan QR Code Digital -->
    <div class="grid grid-cols-2 text-xs pt-6 gap-8">
        <div class="flex flex-col items-center text-center">
            <p>Mengetahui,</p>
            <p class="font-bold">Pejabat Pembuat Komitmen / Kasubag Tata Usaha</p>
            <div class="my-2 p-1.5 border border-gray-800 rounded-xl bg-white shadow-sm inline-block">
                @if(isset($qrSvg))
                    {!! $qrSvg !!}
                @endif
            </div>
            <p class="text-[10px] text-gray-500 font-semibold mb-1">Referensi penerbitan {{ $qrReference }}</p>
            <p class="font-bold underline text-sm">Kasubag Kepegawaian & Tata Usaha</p>
            <p class="text-gray-600">Kementerian Hukum Republik Indonesia</p>
        </div>
        <div class="flex flex-col items-center text-center">
            <p>{{ Carbon\Carbon::now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p class="font-bold">Pegawai Non-ASN Bersangkutan</p>
            <div class="h-28 flex items-end justify-center">
                <p class="font-bold underline text-sm">( {{ $targetUser?->name ?? ($selectedRole ? 'Pegawai Terlampir' : 'Seluruh Pegawai Terlampir') }} )</p>
            </div>
            <p class="text-gray-600">Tenaga Pendukung Non-ASN</p>
        </div>
    </div>
    <x-layouts.creator-credit class="mt-6 block border-t border-gray-200 pt-2 text-right" />
</body>
</html>
