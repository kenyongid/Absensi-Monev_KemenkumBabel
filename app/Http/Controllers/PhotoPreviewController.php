<?php

namespace App\Http\Controllers;

use App\Models\Administration;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\MonevActivity;
use App\Models\User;
use App\Support\OutsourcingHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PhotoPreviewController extends Controller
{
    // AWAL Otorisasi berkas privat dan pratinjau
    // Periksa pemilik serta cakupan akses sebelum membuka berkas atau membuat thumbnail.
    public function __invoke(Request $request, string $path)
    {
        abort_unless(preg_match('~\A(users-image|attendance_checkin|attendance_checkout|monev_activity_photos|leave_attachments)/[A-Za-z0-9_-]+\.(jpe?g|png|webp|pdf)\z~i', $path, $parts), 404);
        $user = $request->user();
        $visibleOwners = User::visibleTo($user)
            ->when(!$user->canMonitorAttendance(), fn ($q) => $q->whereKey($user->id))
            ->select('id');
        $recordOwners = User::query()->when(!$user->canMonitorAttendance(), fn ($q) => $q->whereKey($user->id))->select('id');
        $authorized = match ($parts[1]) {
            'users-image' => Employee::where('photo', $path)->whereIn('user_id', $visibleOwners)->exists(),
            'attendance_checkin', 'attendance_checkout' => OutsourcingHistory::records(
                Attendance::where($parts[1] === 'attendance_checkin' ? 'check_in_photo' : 'check_out_photo', $path), $user
            )->whereIn('user_id', $recordOwners)->exists(),
            'monev_activity_photos' => OutsourcingHistory::records(MonevActivity::whereJsonContains('photos', $path), $user)->whereIn('user_id', $recordOwners)->exists()
                || OutsourcingHistory::records(Attendance::whereJsonContains('activity_photos', $path), $user)->whereIn('user_id', $recordOwners)->exists(),
            'leave_attachments' => $user->role !== 'outsourcing' && Administration::where('attachment', $path)
                ->whereIn('user_id', $visibleOwners)->exists(),
        };
        abort_unless($authorized, 404);

        $original = Storage::disk('employee-files')->path($path);
        abort_unless(is_file($original), 404);
        $mime = match (strtolower($parts[2])) {
            'pdf' => 'application/pdf',
            'webp' => 'image/webp',
            'png' => 'image/png',
            default => 'image/jpeg',
        };
        $headers = ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        if ($request->boolean('original') || $mime === 'application/pdf' || !function_exists('imagewebp') || filesize($original) <= 24 * 1024) {
            return response()->file($original, $headers);
        }

        $key = hash('sha256', $path . '|' . filemtime($original) . '|' . filesize($original));
        $cache = storage_path('framework/cache/photo-previews/' . $key . '.webp');
        if (!is_file($cache)) {
            $preview = $this->resize($original);
            if (!$preview || strlen($preview) >= filesize($original)) {
                return response()->file($original, $headers);
            }

            File::ensureDirectoryExists(dirname($cache));
            File::replace($cache, $preview);
        }

        $response = response()->file($cache, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ])->setAutoEtag();
        $response->isNotModified($request);

        return $response;
    }

    private function resize(string $path): ?string
    {
        $size = @getimagesize($path);
        if (!$size || $size[0] * $size[1] > 12_000_000) {
            return null;
        }

        $source = match ($size[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        if (!$source) {
            return null;
        }

        $scale = min(1, 320 / max($size[0], $size[1]));
        $preview = imagescale($source, max(1, (int) round($size[0] * $scale)), max(1, (int) round($size[1] * $scale)));
        if (!$preview) {
            return null;
        }

        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (@exif_read_data($path)['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($preview, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
            }
            $angle = match ($orientation) {
                3 => 180,
                5, 8 => 90,
                6, 7 => -90,
                default => 0,
            };
            if ($angle) {
                $preview = imagerotate($preview, $angle, 0) ?: $preview;
            }
        }

        imagepalettetotruecolor($preview);
        imagealphablending($preview, false);
        imagesavealpha($preview, true);
        ob_start();
        try {
            return imagewebp($preview, null, 78) ? (ob_get_contents() ?: null) : null;
        } finally {
            ob_end_clean();
        }
    }
    // AKHIR Otorisasi berkas privat dan pratinjau
}
