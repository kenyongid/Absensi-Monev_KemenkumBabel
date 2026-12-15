{{-- AWAL Dokumen cetak rekap bulanan dan tahunan --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @isset($reportFingerprint)
        <meta name="sijarin-report-fingerprint" content="{{ $reportFingerprint }}">
    @endisset
    <link rel="icon" type="image/png" href="{{ asset('kemenkum.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="print-report formal-document bg-white">
    <x-layouts.report-header
        heading="Rekap presensi dan Monev"
        :period="$monthName . ' · Tenaga Non-ASN / PPNPN'"
        :back-url="$yearly ? route('dashboard') : route('attendance.recap', ['month' => $month, 'year' => $year, 'user_id' => $selectedUserId, 'status' => $statusFilter])"
        :back-label="$yearly ? 'Kembali ke Dashboard' : 'Kembali ke Rekap'">
        <p class="mt-1 text-xs text-slate-600">
            @if($selectedRole) Divisi {{ $selectedRole->name }} · @endif
            {{ count($daysOff) }} hari libur kerja
        </p>
    </x-layouts.report-header>

    @if($targetUser)
        <div class="mb-4 text-xs space-y-1">
            <div class="grid grid-cols-4 max-w-md">
                <span class="font-semibold text-gray-700">Nama Pegawai</span>
                <span class="col-span-3">: {{ $targetUser->name }}</span>
                <span class="font-semibold text-gray-700">Divisi</span>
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
    <div class="print-report-table">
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
    </div>

    <x-layouts.report-footer
        :qr-svg="$qrSvg ?? null"
        :qr-reference="$qrReference ?? null"
        :date="($approval?->signed_at ?? now(\App\Support\WorkCalendar::TIMEZONE))->locale('id')->translatedFormat('d F Y')"
        :signer="$targetUser?->name ?? ($selectedRole ? 'Pegawai Terlampir' : 'Seluruh Pegawai Terlampir')"
        signer-role="Pegawai Non-ASN Bersangkutan"
        approval-role="Supervisor"
        :approval-name="$approval?->signer_name"
        :signature-url="$signatureUrl ?? null"
        :signature-qr="$signatureQr ?? null"
        :monitoring="$approval === null" />
</body>
</html>
{{-- AKHIR Dokumen cetak rekap bulanan dan tahunan --}}
