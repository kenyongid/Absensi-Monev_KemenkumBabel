@props(['title', 'compact' => false])

<x-layout-app :title="$title">
    <div class="auth-shell">
        <main class="login-page">
            <div class="login-brand">
                <img class="login-brand-mark" src="{{ asset('kemenkum-silhouette.svg') }}" alt="" width="159" height="184">
                <div class="login-brand-copy">
                    <p class="login-brand-title">{{ config('app.name') }}</p>
                    <p>{{ config('app.brand_description') }}</p>
                </div>
            </div>
            <section class="login-card login-panel" aria-labelledby="auth-title">
                {{ $slot }}
            </section>
        </main>
        <x-layouts.footer :compact="$compact" />
    </div>
</x-layout-app>
