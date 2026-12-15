<section aria-labelledby="recap-request-title" class="mb-5 rounded-xl border border-blue-200 bg-blue-50 p-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="recap-request-title" class="font-bold text-blue-950">Persetujuan cetak · {{ $monthName }}</h2>
            @if($canPrintApprovedRecap)
                <p class="mt-1 text-sm text-blue-900">Disetujui atas nama {{ $recapRequest->signer_name }}.</p>
            @elseif($recapRequest?->status === 'pending')
                <p class="mt-1 text-sm text-blue-900">Menunggu peninjauan Supervisor.</p>
            @elseif($recapRequest?->status === 'approved')
                <p class="mt-1 text-sm text-blue-900">Isi rekap berubah setelah disetujui. Ajukan ulang untuk mencetak versi terbaru.</p>
            @elseif($recapRequest?->status === 'rejected')
                <p class="mt-1 text-sm text-rose-800">Ditolak. {{ $recapRequest->review_note }}</p>
            @else
                <p class="mt-1 text-sm text-blue-900">Ajukan persetujuan untuk mencetak rekap lengkap pada bulan ini.</p>
            @endif
        </div>
        @if($canPrintApprovedRecap)
            <a href="{{ route('attendance.recap-requests.print', $recapRequest) }}" target="_blank" rel="noopener"
                class="app-action">Cetak rekap disetujui</a>
        @elseif($recapRequest?->status !== 'pending')
            <form method="POST" action="{{ route('attendance.recap-requests.store') }}">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <input type="hidden" name="year" value="{{ $year }}">
                <button type="submit" class="app-action">{{ $recapRequest ? 'Ajukan ulang' : 'Ajukan ke Supervisor' }}</button>
            </form>
        @endif
    </div>
    @if(session('recap_message'))
        <p role="status" class="mt-2 text-sm font-semibold text-blue-950">{{ session('recap_message') }}</p>
    @endif
    @error('recap') <p role="alert" class="mt-2 text-sm text-rose-800">{{ $message }}</p> @enderror
</section>
