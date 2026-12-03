@props(['compact' => false])

@php($supportNumber = preg_replace('/[ +().-]/', '', (string) config('app.admin_whatsapp')))

<footer @class(['app-footer', 'verification-footer' => $compact])>
    <span>
        {{ config('app.name') }}
        @unless($compact)
            · Kanwil Kementerian Hukum Kepulauan Bangka Belitung
        @endunless
    </span>
    <div class="app-footer-links">
        @if(preg_match('/\A[1-9][0-9]{6,14}\z/', $supportNumber))
            <a class="app-support-link" href="https://wa.me/{{ $supportNumber }}"
                aria-label="Hubungi Admin melalui WhatsApp untuk kebutuhan mendesak">
                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                Hubungi Admin
            </a>
        @else
            <span class="text-xs">Hubungi Admin · WhatsApp +62 8xx-xxxx-xxxx (contoh)</span>
        @endif
        <x-layouts.creator-credit />
    </div>
</footer>
