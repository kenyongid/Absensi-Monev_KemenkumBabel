<header class="app-header">
    <div class="app-header-inner">
        <div class="app-header-start">
            <button type="button" class="header-icon sidebar-toggle" data-sidebar-toggle
                aria-controls="app-sidebar" aria-expanded="true" aria-label="Tutup menu navigasi" hidden>
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <div class="app-brand">
                <x-layouts.brand-mark size="48" />
                <div class="app-brand-copy">
                    <strong class="app-brand-name">{{ config('app.name') }}</strong>
                    <strong class="app-brand-short">PARAI</strong>
                    <span class="app-brand-subtitle">{{ config('app.brand_description') }}</span>
                </div>
            </div>
        </div>

        @php
            $user = auth()->user();
            $canReview = in_array($user->role, ['admin', 'supervisor'], true);
            $profilePhoto = $user->employee?->photo
                ? route('photo.preview', ['path' => $user->employee->photo])
                : asset('blank_profile.png');
        @endphp

        <div class="app-account">
            <div class="app-account-name">
                <strong>{{ $user->name }}</strong>
                @if($user->role === 'outsourcing')
                    <span>{{ $user->employee?->outsourcingCompany?->name ?? 'Outsourcing' }}</span>
                @else
                    <span>{{ $user->employee?->role?->name ?? 'Divisi belum ditetapkan' }}</span>
                @endif
            </div>

            {{-- AWAL Lonceng antrean izin/cuti dan cetak rekap --}}
            <details class="app-notifications" data-notifications
                @if($canReview) data-url="{{ route('notifications.reviews') }}" @endif>
                <summary class="header-icon" aria-label="Notifikasi">
                    <i class="fa-regular fa-bell" aria-hidden="true"></i>
                    <span class="notice-count" data-notice-count aria-hidden="true" hidden></span>
                </summary>
                <div class="notice-panel">
                    <h2>Notifikasi</h2>
                    <p data-notice-message role="status">{{ $canReview ? 'Memuat notifikasi…' : 'Belum ada notifikasi.' }}</p>
                    @if($canReview)
                        <a class="app-action app-action-secondary notice-link" data-notice-item="leave_count"
                            href="{{ route('administration.index', ['status' => 'pending']) }}" hidden>
                            <span>Izin dan cuti</span>
                            <strong data-notice-item-count></strong>
                        </a>
                        <a class="app-action app-action-secondary notice-link" data-notice-item="recap_count"
                            href="{{ route('attendance.recap-requests.index') }}" hidden>
                            <span>Pengajuan cetak rekap</span>
                            <strong data-notice-item-count></strong>
                        </a>
                    @endif
                </div>
            </details>
            {{-- AKHIR Lonceng antrean izin/cuti dan cetak rekap --}}

            @if($user->role !== 'outsourcing')
                <a class="header-avatar" href="{{ route('users.profile') }}" aria-label="Edit profil">
                    <img src="{{ $profilePhoto }}" alt="" width="40" height="40">
                </a>
            @endif

            {{-- AWAL Form keluar dari PARAI --}}
            <form method="POST" action="{{ route('logout') }}" id="logout-form">
                @csrf
                <button type="submit" class="header-icon" aria-label="Keluar" title="Keluar">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                </button>
            </form>
            {{-- AKHIR Form keluar dari PARAI --}}
        </div>
    </div>
</header>
