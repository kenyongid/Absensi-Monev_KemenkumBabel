@props(['qrSvg', 'qrReference', 'date', 'signer', 'signerRole', 'approvalRole'])

<footer class="print-report-footer">
    <div class="print-report-signatures">
        <section aria-label="Pengesahan laporan">
            <p class="print-report-muted">Mengetahui</p>
            <p class="font-semibold">{{ $approvalRole }}</p>
            <div class="print-report-qr">{!! $qrSvg !!}</div>
            <p class="print-report-muted">Referensi penerbitan <strong>{{ $qrReference }}</strong></p>
            <p class="mt-2 font-semibold">Kasubag Kepegawaian & Tata Usaha</p>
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
