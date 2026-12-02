@if($upcomingHolidays->isNotEmpty() || $user->role === 'admin')
    <section aria-labelledby="pengumuman-libur-title" class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="pengumuman-libur-title" class="text-lg font-bold text-blue-900">Pengumuman Hari Libur</h2>
            @if($user->role === 'admin')
                <a href="#kelola-hari-libur" class="app-action app-action-secondary gap-2">
                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    Atur libur
                </a>
            @endif
        </div>
        <ul class="mt-3 space-y-2 text-sm text-gray-800">
            @forelse($upcomingHolidays as $date => $holiday)
                <li class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <time datetime="{{ $date }}" class="font-semibold">
                        {{ \Carbon\Carbon::parse($date, \App\Support\WorkCalendar::TIMEZONE)->locale('id')->translatedFormat('l, d F Y') }}
                    </time>
                    <span>{{ $holiday }}</span>
                    @if($date === $todayDate)
                        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-900">Hari ini</span>
                    @endif
                </li>
            @empty
                <li>Belum ada hari libur mendatang yang terdaftar.</li>
            @endforelse
        </ul>
    </section>
@endif
