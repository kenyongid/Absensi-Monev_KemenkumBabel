{{-- AWAL Unggahan tanda tangan dalam form edit pegawai --}}
@php($showSignature = old('system_role', $employee->user?->role) === 'supervisor')
<section id="signature-field" aria-labelledby="signature-title" class="space-y-3 border-t border-slate-200 pt-5" @if(!$showSignature) hidden @endif>
    <h2 id="signature-title" class="font-bold text-slate-900">Tanda tangan Supervisor</h2>
    @if($signatureImage)
        <img src="{{ $signatureImage }}" alt="Tanda tangan Supervisor saat ini"
            class="h-16 w-40 rounded-lg border border-slate-200 object-contain">
    @endif
    <div>
        <label for="supervisor-signature" class="block text-sm font-semibold text-slate-700">
            {{ $signatureImage ? 'Ganti gambar tanda tangan' : 'Unggah gambar tanda tangan' }}
        </label>
        <input id="supervisor-signature" name="signature" type="file" accept="image/jpeg,image/png,image/webp"
            aria-describedby="supervisor-signature-help" @disabled(!$showSignature)
            class="mt-2 block w-full min-w-0 text-sm text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-blue-100 file:px-3 file:py-2 file:font-semibold file:text-blue-900">
        <p id="supervisor-signature-help" class="mt-1 text-xs text-slate-600">PNG, JPG, atau WebP hingga 1 MB. Gambar baru dipakai pada persetujuan berikutnya.</p>
        @error('signature') <p role="alert" class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
    </div>
</section>
{{-- AKHIR Unggahan tanda tangan dalam form edit pegawai --}}
