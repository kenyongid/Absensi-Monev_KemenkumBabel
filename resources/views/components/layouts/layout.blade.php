<x-layout-app :title="$title">

    <div class="flex flex-col min-h-screen">
        <x-layouts.navbar />

        <div class="app-shell flex flex-1">
            <x-layouts.sidebar :active="$active ?? ''" />

            <main class="app-content relative flex-1 px-6 py-4">
                {{ $slot }}
            </main>
        </div>

        <x-layouts.footer />
    </div>

</x-layout-app>
