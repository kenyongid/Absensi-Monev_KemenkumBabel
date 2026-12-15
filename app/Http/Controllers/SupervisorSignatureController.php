<?php

namespace App\Http\Controllers;

use App\Models\Administration;
use App\Models\RecapRequest;
use App\Support\SupervisorApproval;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SupervisorSignatureController extends Controller
{
    // AWAL QR publik tanda tangan
    // Rute wajib bertanda tangan. Respons hanya berisi citra dari persetujuan yang dituju.
    public function leave(int $id): Response
    {
        $leave = Administration::where('status', 'approved')->findOrFail($id, ['signer_signature_path']);

        return $this->image($leave->signer_signature_path);
    }

    public function recap(Request $request, int $id): Response
    {
        $approval = RecapRequest::where('status', 'approved')->findOrFail($id);
        // Satu permintaan bulanan dapat disetujui ulang. QR lama tidak boleh memuat tanda tangan baru.
        abort_unless(hash_equals($approval->signatureVersion(), $request->string('version')->toString()), 404);

        return $this->image($approval->signer_signature_path);
    }

    private function image(?string $path): Response
    {
        $image = SupervisorApproval::publicSignaturePng($path);
        abort_unless($image, 404, 'Gambar tanda tangan tidak tersedia.');

        return response($image, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }
    // AKHIR QR publik tanda tangan
}
