@props(['qrSvg', 'qrReference', 'date', 'signer', 'signerRole', 'approvalRole', 'approvalName' => null, 'signatureUrl' => null, 'signatureQr' => null, 'monitoring' => false])

<footer class="print-report-footer">
    <div class="print-report-signatures">
        <section aria-label="Pengesahan laporan">
            @if($monitoring)
                <p class="font-semibold">Rekap pemantauan</p>
            @else
                <p class="print-report-muted">{{ $approvalName ? 'Disetujui oleh' : 'Mengetahui' }}</p>
                <p class="font-semibold">{{ $approvalRole }}</p>
                <x-layouts.signature-qr :url="$signatureUrl" :svg="$signatureQr" />
                <p class="mt-2 font-semibold">{{ $approvalName ?? 'Kasubag Kepegawaian & Tata Usaha' }}</p>
            @endif
            @if($qrSvg)
                <div class="print-report-qr">{!! $qrSvg !!}</div>
                <p class="print-report-muted">Referensi penerbitan <strong>{{ $qrReference }}</strong></p>
            @endif
        </section>
        <section aria-label="Pihak yang menandatangani">
            <p class="print-report-muted">{{ $date }}</p>
            <p class="font-semibold">{{ $signerRole }}</p>
            <p class="print-report-signature font-semibold">{{ $signer }}</p>
        </section>
    </div>
    <div class="print-report-credit">
        <span>{{ config('app.name') }}</span>
        <x-layouts.creator-credit />
    </div>
</footer>
