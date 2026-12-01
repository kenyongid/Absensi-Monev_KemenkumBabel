<x-layouts.layout :title="$title" :active="$active">
    <div class="flex flex-col items-center justify-center">
        <div class="bg-white w-[60%] py-9 px-12 rounded-xl border border-gray-200">
            <form action="{{ route('admin.update', $employee->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @if($errors->any())
                    <p role="alert" class="text-red-600 text-sm mb-4">
                        Perubahan belum tersimpan. {{ $errors->first() }}
                    </p>
                @endif
                <div class="flex flex-wrap items-center gap-3">
                    <img id="image-preview"
                        src="{{ $employee->photo ? asset('storage/' . $employee->photo) : asset('blank_profile.png') }}"
                        alt="Pratinjau foto profil" class="w-24 h-24 rounded-full object-cover">
                    <div class="min-w-0">
                        <div class="ml-5">
                            <h1 class="font-semibold text-xl">{{ $employee->user->name ?? 'No username' }}</h1>
                            <p class="tex-xs">{{ $employee->role->name ?? 'No devisi' }}</p>
                        </div>
                        <div class="ml-5 mt-2">
                            <label for="photo" class="block text-sm font-semibold">Foto profil</label>
                            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                                aria-describedby="photo-help" class="block w-full text-sm">
                            <p id="photo-help" class="text-xs mt-1">JPG, PNG, atau WebP hingga 5 MB.</p>
                            @error('photo')
                                <p class="text-red-600 text-xs">{{ $message }}</p>
                            @enderror
                            <button type="button" id="reset-photo" class="text-xs mt-2 underline" hidden>Batal pilih foto</button>
                        </div>
                    </div>
                </div>

                @include('admin.edit.profile-fields')

                @include('admin.edit.password-fields')

                @include('admin.edit.actions')
            </form>
        </div>
    </div>
    @include('admin.edit.scripts')
</x-layouts.layout>
