<x-layout-app :title="$title">

    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>
    <div class="app-layout">
        <x-layouts.navbar />

        <div class="app-shell">
            <x-layouts.sidebar :active="$active ?? ''" />
            <x-layouts.sidebar :active="$active ?? ''" :mobile="true" />

            <main id="main-content" class="app-content" tabindex="-1">
                {{ $slot }}
            </main>
        </div>

        <x-layouts.footer />
    </div>

</x-layout-app>
