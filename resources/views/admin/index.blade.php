<x-layouts.layout :title="$title" :active="$active">
    <x-layouts.page-heading title="Pegawai">
        <a href="{{ route('admin.create') }}" class="app-action">Tambah pegawai</a>
    </x-layouts.page-heading>

    @error('username_confirmation')
        <p class="mb-4 rounded-lg bg-rose-50 p-3 text-sm font-semibold text-rose-700" role="alert">{{ $message }}</p>
    @enderror

    <section aria-label="Daftar pegawai" class="w-full rounded-xl bg-white border">
        <!-- Search and Add Button -->
        <div class="admin-toolbar flex items-center justify-between mb-2 pt-3 px-6">
            {{-- AWAL Form filter data pegawai --}}
            <form action="{{ route('admin.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative flex items-center">
                    <input type="search" placeholder="Cari nama atau email" aria-label="Cari nama atau email"
                        class="table-filter pl-9 pr-4 py-1 text-sm"
                        value="{{ request('search') }}" name="search" />
                    <svg class="size-5 ml-3 z-0 absolute" viewBox="0 0 41 41" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd" clip-rule="evenodd"
                            d="M19.5196 4C17.2041 4.0002 14.9222 4.55412 12.8644 5.61556C10.8065 6.677 9.0323 8.21517 7.68979 10.1017C6.34729 11.9883 5.47541 14.1686 5.14689 16.4607C4.81838 18.7527 5.04275 21.0901 5.8013 23.2778C6.55985 25.4655 7.83058 27.4401 9.50746 29.0369C11.1843 30.6336 13.2188 31.8062 15.441 32.4567C17.6632 33.1073 20.0088 33.217 22.282 32.7767C24.5552 32.3364 26.6902 31.3589 28.5088 29.9257L34.7477 36.1645C35.0699 36.4757 35.5014 36.6479 35.9493 36.644C36.3972 36.6401 36.8257 36.4604 37.1425 36.1437C37.4592 35.827 37.6389 35.3985 37.6427 34.9506C37.6466 34.5026 37.4744 34.0711 37.1633 33.7489L30.9244 27.5101C32.6123 25.3689 33.6632 22.7958 33.9569 20.0852C34.2506 17.3746 33.7753 14.6361 32.5853 12.1831C31.3953 9.73003 29.5388 7.66157 27.2281 6.2144C24.9175 4.76722 22.246 3.99982 19.5196 4ZM8.41543 18.5208C8.41543 15.5758 9.58533 12.7514 11.6678 10.669C13.7502 8.58657 16.5746 7.41667 19.5196 7.41667C22.4646 7.41667 25.289 8.58657 27.3714 10.669C29.4539 12.7514 30.6238 15.5758 30.6238 18.5208C30.6238 21.4658 29.4539 24.2902 27.3714 26.3727C25.289 28.4551 22.4646 29.625 19.5196 29.625C16.5746 29.625 13.7502 28.4551 11.6678 26.3727C9.58533 24.2902 8.41543 21.4658 8.41543 18.5208Z"
                            fill="#616161" fill-opacity="0.6" />
                    </svg>
                </div>
                <div>
                    <select name="role"
                        class="primary-gray font-medium rounded-lg py-1 px-2 text-sm border outline-none"
                        aria-label="Divisi">
                        <option value="">Semua divisi</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" {{ request('role') == $role->id ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="app-action">Cari</button>
            </form>
            {{-- AKHIR Form filter data pegawai --}}
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full border-collapse ">
                <thead class="bg-[#F9F9F9]">
                    <tr>
                        <th class="w-[3%] pl-4 py-2 primary-gray text-left font-medium text-sm">No</th>
                        <th class="w-[10%] px-4 py-2 primary-gray text-left font-medium text-sm">Nama</th>
                        <th class="w-[8%] px-4 py-2 primary-gray text-left font-medium text-sm">Divisi</th>
                        <th class="w-[3%] px-2 py-2 primary-gray text-left font-medium text-sm">Role</th>
                        <th class="px-4 py-2 primary-gray text-left font-medium text-sm">Status Pegawai</th>
                        <th class="w-[8%] px-4 py-2 primary-gray text-left font-medium text-sm">Email</th>
                        <th class="w-28 px-4 py-2 primary-gray text-center font-medium text-sm">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <!-- Row -->
                    @foreach ($employees as $index => $employee)
                        <tr class="group hover:bg-[#F5F5F5] font-medium transition">
                            <td class="pl-6 py-2.5 text-sm text-gray-500">
                                {{ $employees->firstItem() + $index }}
                            </td>
                            <td class="px-4 py-2.5 text-sm">
                                <a href="{{ route('admin.edit', $employee->id) }}" class="flex min-h-11 items-center gap-2 rounded-lg font-semibold text-gray-900 transition hover:text-blue-700 hover:underline" title="Ubah data pegawai">
                                    <img loading="lazy" decoding="async" src="{{ $employee->photo ? route('photo.preview', ['path' => $employee->photo]) : asset('blank_profile.png') }}"
                                        alt="" width="32" height="32" class="size-8 shrink-0 rounded-full object-cover">
                                    <span class="min-w-0">
                                        <span class="block break-words">{{ $employee->user->name ?? 'Tanpa nama' }}</span>
                                        @if($employee->user?->username)
                                            <span class="block break-words text-xs font-normal text-slate-600">{{ $employee->user->username }}</span>
                                        @endif
                                    </span>
                                </a>
                                @if($employee->user?->disabled_at)
                                    <p class="mt-1 text-xs font-semibold text-rose-700">Akun nonaktif</p>
                                @endif
                            </td>
                            <td class="px-2 py-2.5 text-sm">
                                <span class="px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-gray-100 text-gray-700">
                                    {{ $employee->role->name ?? 'Belum ditetapkan' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-sm">
                                @if($employee->user?->role === 'admin')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-blue-100 text-blue-800">
                                        Admin Utama
                                    </span>
                                @elseif($employee->user?->role === 'supervisor')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-purple-100 text-purple-800">
                                        Supervisor
                                    </span>
                                @elseif($employee->user?->role === 'outsourcing')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800">
                                        Outsourcing
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                        Pegawai
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-sm text-gray-700">
                                @if($employee->outsourcingCompany)
                                    <span class="font-semibold">Outsourcing</span>
                                    <span class="block text-xs text-slate-600">{{ $employee->outsourcingCompany->name }}</span>
                                    @if($employee->status)
                                        <span class="block text-xs text-slate-600">{{ $employee->status }}</span>
                                    @endif
                                @else
                                    {{ $employee->status ?? 'Belum ditetapkan' }}
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-sm text-gray-600">
                                {{ $employee->user->email ?? 'No email' }}
                            </td>
                            <td class="px-4 py-2.5 text-center text-sm">
                                <div class="flex flex-col items-center gap-2">
                                    @if($employee->user && !$employee->user->disabled_at && $employee->user->role !== 'admin')
                                        <button type="button" data-employee-id="{{ $employee->id }}" data-employee-name="{{ $employee->user->name }}" onclick="confirmDeactivateAccount(this.dataset.employeeId, this.dataset.employeeName)"
                                            class="app-action app-action-secondary admin-account-action">
                                            Nonaktifkan
                                        </button>
                                    @endif
                                    @if($employee->user && $employee->user->id !== auth()->id())
                                        @include('admin.permanent-delete', [
                                            'account' => $employee->user,
                                            'deleteUrl' => route('admin.destroy-permanently', $employee, false),
                                        ])
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <!-- Row -->
                </tbody>
            </table>
            @if($employees->hasPages())
                <div class="flex justify-between items-center my-5 px-6">
                    {{ $employees->appends(['search' => $search, 'role' => $roleFilter])->links() }}
                </div>
            @endif
        </div>
    </section>

    @if($accountsWithoutProfile?->isNotEmpty())
        {{-- AWAL Akun lama tanpa profil pegawai --}}
        <section aria-labelledby="accounts-without-profile" class="mt-5 rounded-xl border bg-white p-4">
            <h2 id="accounts-without-profile" class="font-semibold">Akun tanpa profil pegawai</h2>
            <ul class="divide-y divide-gray-200">
                @foreach($accountsWithoutProfile as $account)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div class="min-w-0 break-words text-sm">
                            <p class="font-semibold">{{ $account->name }}</p>
                            <p class="text-slate-600">
                                {{ $account->username }} · {{ match ($account->role) {
                                    'admin' => 'Admin', 'supervisor' => 'Supervisor', 'outsourcing' => 'Outsourcing', default => 'Pegawai',
                                } }}
                                @if($account->disabled_at) · Nonaktif @endif
                            </p>
                        </div>
                        @if($account->id !== auth()->id())
                            @include('admin.permanent-delete', [
                                'account' => $account,
                                'deleteUrl' => route('admin.accounts.destroy-permanently', $account, false),
                            ])
                        @endif
                    </li>
                @endforeach
            </ul>
            {{ $accountsWithoutProfile->links() }}
        </section>
        {{-- AKHIR Akun lama tanpa profil pegawai --}}
    @endif
</x-layouts.layout>
<script>
    // AWAL Konfirmasi nonaktifkan akun
    function confirmDeactivateAccount(employeeId, employeeName) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Nonaktifkan akun pegawai?',
                text: `Akun ${employeeName} akan kehilangan akses masuk. Arsip tetap tersimpan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, nonaktifkan',
                cancelButtonText: 'Batal',
                buttonsStyling: false,
                focusCancel: true,
                customClass: {
                    popup: 'rounded-2xl shadow-2xl border border-rose-200',
                    actions: 'admin-account-alert-actions',
                    confirmButton: 'app-action app-action-danger min-h-11',
                    cancelButton: 'app-action app-action-secondary min-h-11',
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    fetch(`/admin/${employeeId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Akun dinonaktifkan',
                                text: `Akun ${employeeName} dinonaktifkan.`,
                                buttonsStyling: false,
                                customClass: { confirmButton: 'app-action min-h-11' },
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: 'Akun gagal dinonaktifkan',
                                text: data.message || 'Coba lagi.',
                                icon: 'error',
                                buttonsStyling: false,
                                customClass: { confirmButton: 'app-action min-h-11' },
                            });
                        }
                    })
                    .catch(err => {
                        Swal.fire({
                            title: 'Akun gagal dinonaktifkan',
                            text: 'Terjadi kendala saat menghubungi server. Coba lagi.',
                            icon: 'error',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'app-action min-h-11' },
                        });
                    });
                }
            });
        } else {
            if (confirm(`Apakah Anda yakin ingin menonaktifkan akun pegawai ${employeeName}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/admin/${employeeId}`;
                form.innerHTML = `
                    <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')}">
                    <input type="hidden" name="_method" value="DELETE">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    }
    // AKHIR Konfirmasi nonaktifkan akun

    // AWAL Konfirmasi penghapusan permanen dengan username akun yang dipilih
    async function confirmPermanentAccountDelete(form) {
        const { username, employeeName } = form.dataset;
        const impact = `Akun ${employeeName} dan data miliknya akan terhapus permanen, termasuk profil, absensi, Monev, izin/cuti, dan rekap jika ada.`;
        const instruction = `Ketik username ${username} untuk melanjutkan.`;
        let confirmation;

        if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
                title: 'Hapus akun ini?',
                text: impact,
                icon: 'warning',
                input: 'text',
                inputLabel: instruction,
                inputAttributes: { autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false' },
                inputValidator: value => value.trim() === username ? undefined : 'Username yang diketik harus sama.',
                showCancelButton: true,
                confirmButtonText: 'Hapus permanen',
                cancelButtonText: 'Batal',
                buttonsStyling: false,
                customClass: {
                    actions: 'admin-account-alert-actions',
                    confirmButton: 'app-action app-action-danger min-h-11',
                    cancelButton: 'app-action app-action-secondary min-h-11',
                },
            });
            if (!result.isConfirmed) return;
            confirmation = result.value;
        } else {
            confirmation = window.prompt(`${impact}\n\n${instruction}`);
            if (confirmation === null) return;
            if (confirmation.trim() !== username) {
                window.alert('Username yang diketik harus sama.');
                return;
            }
        }

        form.elements.username_confirmation.value = confirmation.trim();
        form.requestSubmit();
    }
    // AKHIR Konfirmasi penghapusan permanen dengan username akun yang dipilih
</script>
