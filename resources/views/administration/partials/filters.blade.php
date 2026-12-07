{{-- Filter Bar --}}
<div class="bg-white border rounded-xl p-4 shadow-sm mb-6 flex flex-wrap items-center justify-between gap-4">
    {{-- AWAL Form filter daftar izin dan cuti --}}
    <form action="" method="GET" class="flex flex-wrap items-center gap-3">
        <input type="search" name="search" aria-label="Cari nama pemohon"
            value="{{ request()->string('search') }}" placeholder="Cari nama pemohon"
            class="table-filter px-3 text-sm">
        <button type="submit" class="app-action">Cari</button>

        {{-- Filter Kategori --}}
        @if(auth()->user()->role !== 'outsourcing')
        <div>
            <select name="leave_category"
                class="text-gray-700 font-medium rounded-lg py-1.5 px-3 text-xs border border-gray-300 outline-none bg-gray-50 focus:ring-1 focus:ring-blue-500"
                onchange="this.form.requestSubmit()">
                <option value="">Semua Kategori Izin</option>
                @foreach ($categories as $key => $label)
                    <option value="{{ $key }}" {{ request('leave_category') === $key ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
        @endif

        {{-- Filter Status --}}
        <div>
            <select name="status"
                class="text-gray-700 font-medium rounded-lg py-1.5 px-3 text-xs border border-gray-300 outline-none bg-gray-50 focus:ring-1 focus:ring-blue-500"
                onchange="this.form.requestSubmit()">
                <option value="">Semua Status Approval</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending (Menunggu)</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
            </select>
        </div>

        {{-- Filter Pegawai (Admin Only) --}}
        @if(auth()->user()->role === 'admin')
            <div>
                <select name="user_id" class="text-gray-700 font-medium rounded-lg py-1.5 px-3 text-xs border border-gray-300 outline-none bg-gray-50 focus:ring-1 focus:ring-blue-500" onchange="this.form.requestSubmit()">
                    <option value="">Semua Pegawai Non-ASN</option>
                    @foreach(\App\Models\User::with('employee.role')->get() as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ $u->employee?->role?->name ?? 'User' }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
    </form>
    {{-- AKHIR Form filter daftar izin dan cuti --}}

    <span class="text-xs text-gray-500 font-medium">
        Menampilkan {{ $administrations->total() }} total pengajuan
    </span>
</div>
