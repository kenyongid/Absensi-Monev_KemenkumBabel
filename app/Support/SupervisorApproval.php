<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

final class SupervisorApproval
{
    private static function activeSupervisors(): Builder
    {
        return User::where('role', 'supervisor')->whereNull('disabled_at');
    }

    public static function choices(): Collection
    {
        return self::activeSupervisors()->orderBy('name')->get(['id', 'name']);
    }

    // Dipanggil dalam transaksi persetujuan untuk mengunci versi tanda tangan yang dipakai.
    public static function signerSnapshot(Request $request): array
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin', 'supervisor'], true), 403);
        $input = $request->validate([
            'supervisor_id' => $actor->role === 'admin' ? 'required|integer|min:1' : 'prohibited',
        ], ['supervisor_id.required' => 'Pilih Supervisor yang menandatangani dokumen.']);

        $signer = self::activeSupervisors()->lockForUpdate()->find($input['supervisor_id'] ?? $actor->id);
        if (!$signer) {
            throw ValidationException::withMessages(['supervisor_id' => 'Supervisor yang dipilih tidak tersedia atau tidak aktif.']);
        }

        return [
            'signer_id' => $signer->id,
            'signer_name' => $signer->name,
            'signer_signature_path' => $signer->supervisor_signature_path,
            'signed_at' => now(WorkCalendar::TIMEZONE),
        ];
    }

    // AWAL Penyajian gambar privat dan tautan QR publik
    public static function signatureUrl(?string $path, string $route, array $parameters): ?string
    {
        return $path && Storage::disk('employee-files')->exists($path)
            ? URL::signedRoute($route, $parameters, absolute: false)
            : null;
    }

    // Pratinjau pada form Admin.
    public static function signatureImage(?string $path): ?string
    {
        $image = self::readSignature($path);

        return $image ? 'data:' . $image['mime'] . ';base64,' . base64_encode($image['bytes']) : null;
    }

    // Buat ulang gambar dari pikselnya agar tautan publik hanya menyajikan citra tanda tangan.
    public static function publicSignaturePng(?string $path): ?string
    {
        $image = self::readSignature($path);
        if (!$image || !($png = @imagecreatefromstring($image['bytes']))) {
            return null;
        }

        imagealphablending($png, false);
        imagesavealpha($png, true);
        ob_start();
        try {
            return imagepng($png) ? (ob_get_contents() ?: null) : null;
        } finally {
            ob_end_clean();
        }
    }

    private static function readSignature(?string $path): ?array
    {
        if (!$path || !preg_match('~\Asupervisor-signatures/[A-Za-z0-9]+\.(?:jpe?g|png|webp)\z~i', $path)) {
            return null;
        }
        $bytes = Storage::disk('employee-files')->get($path);
        $size = $bytes ? @getimagesizefromstring($bytes) : false;
        if (!$size || $size[0] > 2400 || $size[1] > 1600 || !in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return ['mime' => $size['mime'], 'bytes' => $bytes];
    }
    // AKHIR Penyajian gambar privat dan tautan QR publik
}
