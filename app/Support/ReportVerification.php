<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

final class ReportVerification
{
    public const TITLES = [
        'recap' => 'Rekap kehadiran dan Monev',
        'daily' => 'Laporan kehadiran harian',
        'leave' => 'Bukti pengajuan izin atau cuti',
    ];

    public static function make(string $report, int $size): array
    {
        $reference = Str::upper(Str::random(12));
        $path = URL::signedRoute('report.verify', [
            'report' => $report,
            'reference' => $reference,
            'issued' => now(WorkCalendar::TIMEZONE)->toIso8601String(),
        ], absolute: false);

        $writer = new Writer(new ImageRenderer(new RendererStyle($size), new SvgImageBackEnd()));
        $svg = $writer->writeString(rtrim(config('app.url'), '/') . $path);

        return [
            'qrSvg' => substr($svg, strpos($svg, '<svg')),
            'qrReference' => $reference,
        ];
    }
}
