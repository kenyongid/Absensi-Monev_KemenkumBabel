<?php

namespace App\Http\Controllers;

use App\Models\Administration;
use App\Models\RecapRequest;
use Illuminate\Http\JsonResponse;

class ReviewNotificationController extends Controller
{
    // AWAL Ringkasan lonceng persetujuan
    // Lonceng hanya membutuhkan jumlah yang menunggu pada setiap antrean.
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'leave_count' => Administration::where('status', 'pending')->count(),
            'recap_count' => RecapRequest::forEmployees()->where('status', 'pending')->count(),
        ])->header('Cache-Control', 'private, no-store');
    }
    // AKHIR Ringkasan lonceng persetujuan
}
