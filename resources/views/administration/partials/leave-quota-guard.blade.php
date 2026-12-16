{{-- AWAL Peringatan form saat kuota tidak tersedia --}}
<p data-leave-quota-message
    data-categories="{{ json_encode(\App\Support\AnnualLeaveQuota::CATEGORIES) }}"
    data-blocks="{{ json_encode($quotaBlocks) }}"
    role="status" @if(!$quotaBlockMessage) hidden @endif
    class="mt-2 rounded-md bg-rose-50 px-3 py-2 text-sm font-medium text-rose-800">{{ $quotaBlockMessage }}</p>
<script src="{{ asset('js/leave-quota.js') }}" defer></script>
{{-- AKHIR Peringatan form saat kuota tidak tersedia --}}
