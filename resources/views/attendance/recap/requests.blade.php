<x-layouts.layout title="Permintaan cetak rekap" active="attendance_recap">
    <div class="mx-auto max-w-5xl">
        <x-layouts.page-heading title="Permintaan cetak rekap">
            <a href="{{ route('attendance.recap') }}" class="app-action app-action-secondary">Kembali ke rekap</a>
        </x-layouts.page-heading>
        @if(session('recap_message'))
            <p role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('recap_message') }}</p>
        @endif
        @if($errors->any())
            <p role="alert" class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</p>
        @endif
        <div class="space-y-3">
            @forelse($queue as $item)
                <article class="rounded-xl border border-slate-200 bg-white p-4">
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-slate-900">{{ $item->user->name }}</h2>
                            <p class="text-sm text-slate-600">{{ \Carbon\Carbon::create($item->year, $item->month, 1)->locale('id')->translatedFormat('F Y') }}</p>
                        </div>
                        <a href="{{ route('attendance.recap', ['month' => $item->month, 'year' => $item->year, 'user_id' => $item->user_id]) }}"
                            class="app-action app-action-secondary">Lihat isi rekap</a>
                    </header>
                    @if($item->status === 'pending')
                        <form method="POST" action="{{ route('attendance.recap-requests.review', $item) }}"
                            class="mt-3 space-y-3 border-t border-slate-200 pt-3">
                            @csrf
                            @if(auth()->user()->role === 'admin')
                                <x-layouts.supervisor-select :id="'recap-signer-'.$item->id" :supervisors="$supervisors" />
                            @else
                                <p class="text-sm text-slate-600">Persetujuan memakai nama dan tanda tangan dari akun Anda.</p>
                            @endif
                            <div>
                                <label for="recap-note-{{ $item->id }}" class="mb-1 block text-xs font-semibold text-slate-700">Catatan (wajib saat menolak)</label>
                                <input id="recap-note-{{ $item->id }}" name="review_note" maxlength="255"
                                    class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" name="decision" value="approve" class="app-action app-action-success">Setujui cetak</button>
                                <button type="submit" name="decision" value="reject" formnovalidate class="app-action app-action-danger">Tolak</button>
                            </div>
                        </form>
                    @elseif($item->status === 'approved')
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <p class="text-sm font-semibold text-emerald-800">Disetujui atas nama {{ $item->signer_name }}</p>
                            <a href="{{ route('attendance.recap-requests.print', $item) }}" target="_blank" rel="noopener"
                                class="app-action app-action-secondary">Cetak rekap disetujui</a>
                        </div>
                    @else
                        <p class="mt-3 text-sm text-rose-800">Ditolak. {{ $item->review_note }}</p>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600">Belum ada permintaan cetak rekap.</p>
            @endforelse
        </div>
        {{ $queue->links() }}
    </div>
</x-layouts.layout>
