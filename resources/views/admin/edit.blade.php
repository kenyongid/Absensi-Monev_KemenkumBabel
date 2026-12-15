<x-layouts.layout :title="$title" :active="$active">
    <div class="mx-auto max-w-4xl">
        <x-layouts.page-heading title="Edit pegawai" :description="$employee->user?->name ?? 'Nama belum diisi'">
            <a href="{{ route('admin.index') }}" class="app-action app-action-secondary min-h-11 gap-2">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Kembali ke Pegawai
            </a>
        </x-layouts.page-heading>

        {{-- AWAL Form edit akun dan profil pegawai --}}
        <form action="{{ route('admin.update', $employee->id) }}" method="POST" enctype="multipart/form-data"
            class="min-w-0 space-y-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            @csrf
            @method('PUT')
            @if($errors->any())
                <p role="alert" class="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    Perubahan belum tersimpan. {{ $errors->first() }}
                </p>
            @endif

            <div class="grid min-w-0 gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-center sm:gap-5">
                <img id="image-preview"
                    src="{{ $employee->photo ? route('photo.preview', ['path' => $employee->photo]) : asset('blank_profile.png') }}"
                    alt="Pratinjau foto profil" width="80" height="80" decoding="async"
                    class="size-20 rounded-full border border-slate-200 bg-white object-cover">
                <div class="min-w-0">
                    <label for="photo" class="block text-sm font-semibold text-slate-900">Foto profil</label>
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                        aria-describedby="photo-help"
                        class="mt-2 block w-full min-w-0 text-sm text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-blue-100 file:px-3 file:py-2 file:font-semibold file:text-blue-900">
                    <p id="photo-help" class="mt-1 text-xs text-slate-600">JPG, PNG, atau WebP hingga 5 MB.</p>
                    <button type="button" id="reset-photo" class="mt-2 text-sm font-semibold text-blue-800 underline" hidden>Batal pilih foto</button>
                    @error('photo') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
            </div>

            @include('admin.edit.profile-fields')
            @if($employee->user_id)
                @include('admin.edit.signature-field')
            @endif
            @include('admin.edit.password-fields')
            @include('admin.edit.actions')
        </form>
        {{-- AKHIR Form edit akun dan profil pegawai --}}
    </div>
    @include('admin.edit.scripts')
</x-layouts.layout>
