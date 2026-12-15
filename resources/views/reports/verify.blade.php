<x-layout-app title="Verifikasi penerbitan dokumen">
    <main class="mx-auto max-w-lg px-4 py-12">
        <section class="space-y-3 rounded-xl border bg-white p-6">
            <h1 class="text-xl font-bold text-emerald-800">Referensi penerbitan valid</h1>
            <p class="font-semibold">{{ $title }}</p>
            <p>Referensi <strong>{{ $reference }}</strong></p>
            @if($signer)
                <p>Supervisor penanda tangan <strong>{{ $signer }}</strong></p>
            @endif
            <p class="text-sm text-slate-700">{{ \Carbon\Carbon::parse((string) $issued)->locale('id')->translatedFormat('d F Y, H:i') }} WIB</p>
            <p class="text-sm text-slate-700">Cocokkan referensi ini dengan kode pada laporan. Halaman ini memverifikasi penerbitan referensi oleh PARAI.</p>
            @if($fingerprint)
                <p class="text-sm">Sidik naskah PARAI (SHA-256)</p>
                <code class="block break-all text-xs">{{ $fingerprint }}</code>
                <p class="text-sm text-slate-700">Sidik ini berasal dari naskah yang diterbitkan PARAI sebelum dicetak. Pemindaian QR tidak memeriksa perubahan isi pada salinan PDF atau kertas.</p>
            @endif
        </section>
    </main>
    <x-layouts.footer />
</x-layout-app>
