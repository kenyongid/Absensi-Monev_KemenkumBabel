{{-- AWAL Rincian Monev pada rekap --}}
<p class="mb-4 border-b border-indigo-100 pb-3 text-sm text-slate-600">
    {{ $employee?->name ?? 'Pegawai Non-ASN' }} · {{ $row['date']->locale('id')->translatedFormat('l, d F Y') }}
</p>
<div class="space-y-3">
    @foreach($activities as $activity)
        <article class="rounded-2xl border-2 border-indigo-100 bg-gray-50 p-4 text-sm">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                <h3 class="font-bold text-gray-900">Kegiatan {{ $loop->iteration }}</h3>
                @if($activity->time)
                    <span class="rounded-lg bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-900">{{ substr($activity->time, 0, 5) }} WIB</span>
                @endif
            </div>
            @if($activity->activity_description)
                <p class="whitespace-pre-line rounded-xl border border-gray-200 bg-white p-2.5 text-gray-800">{{ $activity->activity_description }}</p>
            @endif
            @if($activity->obstacle && $activity->obstacle !== 'Tidak ada kendala')
                <p class="mt-2 whitespace-pre-line rounded-xl border border-amber-200 bg-amber-50 p-2.5 text-amber-900">
                    <strong>Kendala</strong><br>{{ $activity->obstacle }}
                </p>
            @endif
            @if($activity->photos)
                <p class="mb-1 mt-3 text-xs font-bold text-gray-700">Bukti foto ({{ count($activity->photos) }})</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($activity->photos as $photo)
                        <button type="button" class="rounded-xl" data-recap-photo="{{ route('photo.preview', ['path' => $photo, 'original' => 1]) }}"
                            aria-label="Bukti foto kegiatan {{ $loop->parent->iteration }}, foto {{ $loop->iteration }}">
                            <img loading="lazy" decoding="async" src="{{ route('photo.preview', ['path' => $photo]) }}" alt=""
                                class="size-16 rounded-xl border-2 border-indigo-200 object-cover shadow-sm transition hover:scale-105">
                        </button>
                    @endforeach
                </div>
            @endif
        </article>
    @endforeach
</div>
{{-- AKHIR Rincian Monev pada rekap --}}
