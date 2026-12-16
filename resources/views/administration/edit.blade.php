<x-layouts.layout :title="$title" :active="$active">
    <div class="mx-auto max-w-3xl my-5">
        <div class="rounded-lg border-2 border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b pb-3">
                <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Edit Pengajuan Izin</h1>
                <span class="text-xs bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full font-medium">Status: {{ ucfirst($administration->status) }}</span>
            </div>

            @include('administration.partials.annual-leave-balance')

            {{-- AWAL Form edit pengajuan izin dan cuti --}}
            <form action="{{ route('administration.update', $administration->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="space-y-4">
                    <!-- Leave Category -->
                    <div class="flex flex-col">
                        <label class="text-sm font-semibold text-gray-700 mb-1">Jenis Izin / Kategori Cuti <span class="text-red-500">*</span></label>
                        <select name="leave_category" class="border px-4 py-2 text-sm bg-white text-gray-700 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400" required>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" {{ old('leave_category', $administration->leave_category) == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('leave_category')
                            <span class="text-red-600 text-xs mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Date Inputs -->
                    <div class="flex flex-col">
                        <label class="text-sm font-semibold text-gray-700 mb-1">Rentang Tanggal <span class="text-red-500">*</span></label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label for="start_date" class="text-xs text-gray-500">Mulai Tanggal:</label>
                                <input type="date" name="start_date" id="start_date" 
                                    class="w-full min-w-0 border px-3 py-2 text-base sm:text-sm rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400"
                                    required value="{{ old('start_date', $administration->start_date) }}">
                                @error('start_date')
                                    <span class="text-red-600 text-xs mt-1">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="min-w-0">
                                <label for="end_date" class="text-xs text-gray-500">Sampai Tanggal:</label>
                                <input type="date" name="end_date" id="end_date" 
                                    class="w-full min-w-0 border px-3 py-2 text-base sm:text-sm rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400"
                                    required value="{{ old('end_date', $administration->end_date) }}">
                                @error('end_date')
                                    <span class="text-red-600 text-xs mt-1">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        @include('administration.partials.leave-quota-guard')
                    </div>

                    <fieldset data-leave-quota-fields @disabled($quotaBlockMessage) class="min-w-0 space-y-4 disabled:opacity-60">
                        <!-- Description -->
                        <div class="flex flex-col">
                            <label class="text-sm font-semibold text-gray-700 mb-1" for="description">Uraian / Alasan Izin <span class="text-red-500">*</span></label>
                            <textarea name="description" id="description" rows="3"
                                class="border px-4 py-2 text-sm rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400"
                                placeholder="Jelaskan keperluan izin / cuti Anda secara rinci..." required>{{ old('description', $administration->description) }}</textarea>
                            @error('description')
                                <span class="text-red-600 text-xs mt-1">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Attachment Upload -->
                        <div class="flex flex-col">
                            <label class="text-sm font-semibold text-gray-700 mb-1" for="attachment">
                                Lampiran Bukti Pendukung (Opsional jika ingin mengganti berkas sebelumnya)
                            </label>
                            @if($administration->attachment)
                                <div class="mb-2 text-xs text-blue-600">
                                    Berkas saat ini: <a href="{{ route('photo.preview', ['path' => $administration->attachment, 'original' => 1]) }}" target="_blank" class="underline">Lihat Lampiran</a>
                                </div>
                            @endif
                            <input type="file" name="attachment" id="attachment" accept=".pdf,.jpg,.jpeg,.png"
                                class="w-full min-w-0 border px-3 py-2 text-sm rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400 bg-gray-50">
                            @error('attachment')
                                <span class="text-red-600 text-xs mt-1">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Radio Option -->
                        <div class="grid gap-3 pt-2 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label class="text-sm font-semibold text-gray-700 block mb-1">Membawa Laptop?</label>
                                <div class="flex border p-2 rounded-md bg-white space-x-4">
                                    <label class="flex items-center text-sm text-gray-700 cursor-pointer">
                                        <input type="radio" name="bring_laptop" class="mr-2 accent-blue-600" value="0" {{ old('bring_laptop', $administration->bring_laptop ? '1' : '0') == '0' ? 'checked' : '' }}> Tidak
                                    </label>
                                    <label class="flex items-center text-sm text-gray-700 cursor-pointer">
                                        <input type="radio" name="bring_laptop" class="mr-2 accent-blue-600" value="1" {{ old('bring_laptop', $administration->bring_laptop ? '1' : '0') == '1' ? 'checked' : '' }}> Ya
                                    </label>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <label class="text-sm font-semibold text-gray-700 block mb-1">Dapat Dihubungi?</label>
                                <div class="flex border p-2 rounded-md bg-white space-x-4">
                                    <label class="flex items-center text-sm text-gray-700 cursor-pointer">
                                        <input type="radio" name="contacted" class="mr-2 accent-blue-600" value="0" {{ old('contacted', $administration->contacted ? '1' : '0') == '0' ? 'checked' : '' }}> Tidak
                                    </label>
                                    <label class="flex items-center text-sm text-gray-700 cursor-pointer">
                                        <input type="radio" name="contacted" class="mr-2 accent-blue-600" value="1" {{ old('contacted', $administration->contacted ? '1' : '0') == '1' ? 'checked' : '' }}> Ya
                                    </label>
                                </div>
                            </div>
                        </div>
                    </fieldset>

                    <!-- Buttons -->
                    <div class="grid gap-2 border-t pt-4 sm:flex sm:justify-end">
                        <button type="submit" data-leave-quota-submit @disabled($quotaBlockMessage) class="app-action min-h-11 text-center disabled:cursor-not-allowed disabled:opacity-60 sm:order-2">
                            Simpan Perubahan
                        </button>
                        <a href="{{ route('administration.index') }}" class="app-action app-action-secondary min-h-11 text-center">
                            Kembali
                        </a>
                    </div>
                </div>
            </form>
            {{-- AKHIR Form edit pengajuan izin dan cuti --}}
        </div>
    </div>
</x-layouts.layout>
