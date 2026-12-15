{{-- AWAL Surat keterangan izin atau cuti dan QR tanda tangan --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('kemenkum.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="leave-letter formal-document">
    <nav class="print-toolbar no-print" aria-label="Aksi surat">
        <a href="{{ route('administration.index') }}" class="app-action app-action-secondary">Kembali ke izin dan cuti</a>
        <button type="button" onclick="window.print()" class="app-action">Cetak / Simpan PDF</button>
    </nav>

    <main class="leave-letter-sheet">
        <x-layouts.document-letterhead />
        <div class="document-title">
            <h1>Surat Keterangan Persetujuan Izin/Cuti Non-ASN</h1>
            <p>Nomor Registrasi {{ $docNumber }}</p>
            <span class="leave-letter-approved no-print rounded-full border border-emerald-300 bg-emerald-100 text-emerald-800">Telah Disetujui</span>
        </div>

        <p class="mb-4">
            Berdasarkan permohonan yang diajukan melalui PARAI, pimpinan memberikan persetujuan izin/cuti kepada pegawai berikut.
        </p>

        <dl class="leave-letter-fields mb-5">
            <dt>Nama pegawai</dt>
            <dd>{{ $administration->user?->name ?? '—' }}</dd>
            <dt>NIK</dt>
            <dd>{{ $administration->user?->employee?->nik ?? '—' }}</dd>
            <dt>Divisi</dt>
            <dd>{{ $administration->user?->employee?->role?->name ?? 'Pegawai Non-ASN' }}</dd>
            <dt>Unit kerja</dt>
            <dd>{{ $office->office_name ?? 'Kantor Wilayah Bangka Belitung' }}</dd>
        </dl>

        <h2 class="mb-2 font-bold">Rincian Persetujuan</h2>
        <dl class="leave-letter-fields mb-5">
            <dt>Jenis permohonan</dt>
            <dd>{{ $categories[$administration->leave_category] ?? ucfirst(str_replace('_', ' ', $administration->leave_category)) }}</dd>
            <dt>Periode izin/cuti</dt>
            <dd>{{ \Carbon\Carbon::parse($administration->start_date)->locale('id')->translatedFormat('l, d F Y') }} s.d. {{ \Carbon\Carbon::parse($administration->end_date)->locale('id')->translatedFormat('l, d F Y') }}</dd>
            <dt>Durasi</dt>
            <dd>{{ $administration->lama_hari_cuti }} hari kerja</dd>
            <dt>Alasan permohonan</dt>
            <dd>{{ $administration->description }}</dd>
            <dt>Catatan persetujuan</dt>
            <dd>{{ $administration->approver_note ?? 'Disetujui oleh atasan.' }}</dd>
        </dl>

        <p>Surat keterangan ini diterbitkan setelah pengajuan disetujui.</p>

        {{-- Tanda tangan Supervisor yang ditautkan dari QR --}}
        <div class="leave-letter-signoff">
            <div class="leave-letter-approver">
                <p>{{ \Carbon\Carbon::parse($administration->signed_at ?? $administration->updated_at)->locale('id')->translatedFormat('d F Y') }}</p>
                <p>Menyetujui, {{ $administration->signer_name ? 'Supervisor' : 'Atasan' }}</p>
                <x-layouts.signature-qr :url="$signatureUrl" :svg="$signatureQr" />
                <p class="font-bold">{{ $administration->signer_name ?? $administration->approver?->name ?? 'Kasubag Kepegawaian & Tata Usaha' }}</p>
            </div>
        </div>
        <footer class="print-report-credit mt-5">
            <span>Diterbitkan melalui PARAI</span>
            <x-layouts.creator-credit />
        </footer>
    </main>
</body>
</html>
{{-- AKHIR Surat keterangan izin atau cuti dan QR tanda tangan --}}
