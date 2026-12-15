<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Http\Response;

final class ReportVerification
{
    public const TITLES = [
        'recap' => 'Rekap kehadiran dan Monev',
        'daily' => 'Laporan kehadiran harian',
        'leave' => 'Bukti pengajuan izin atau cuti',
    ];

    public static function render(string $view, array $data, string $report, int $size, ?string $signer = null): Response
    {
        $reference = Str::upper(Str::random(12));
        $qrPlaceholder = '<!-- sapa-qr-' . $reference . ' -->';
        $hashPlaceholder = 'SAPA-FINGERPRINT-' . $reference;
        $html = view($view, [
            ...$data,
            'qrSvg' => $qrPlaceholder,
            'qrReference' => $reference,
            'reportFingerprint' => $hashPlaceholder,
        ])->render();
        $fingerprint = hash('sha256', str_replace([$qrPlaceholder, $hashPlaceholder], '', $html));
        $path = URL::signedRoute('report.verify', [
            'report' => $report,
            'reference' => $reference,
            'issued' => now(WorkCalendar::TIMEZONE)->toIso8601String(),
            'fingerprint' => $fingerprint,
            ...($signer ? ['signed_by' => $signer] : []),
        ], absolute: false);

        return response(str_replace(
            [$qrPlaceholder, $hashPlaceholder],
            [self::qrSvg($path, $size), $fingerprint],
            $html,
        ))->header('Cache-Control', 'private, no-store');
    }

    public static function qrSvg(string $path, int $size): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size), new SvgImageBackEnd()));
        $svg = $writer->writeString(rtrim(config('app.url'), '/') . $path);

        return substr($svg, strpos($svg, '<svg'));
    }
}
