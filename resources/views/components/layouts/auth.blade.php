@props(['title', 'compact' => false])

<x-layout-app :title="$title">
    <div class="auth-shell">
        <main class="login-page">
            <div class="login-brand">
                <x-layouts.brand-mark size="208" class="login-brand-mark" />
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
