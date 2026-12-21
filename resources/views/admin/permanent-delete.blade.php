{{-- AWAL Tindakan hapus akun secara permanen --}}
<form method="POST" action="{{ $deleteUrl }}" data-username="{{ $account->username }}"
    data-employee-name="{{ $account->name }}" data-submit-message="Menghapus akun…">
    @csrf
    @method('DELETE')
    <input type="hidden" name="username_confirmation">
    <button type="button" onclick="confirmPermanentAccountDelete(this.form)"
        class="app-action app-action-danger admin-account-action"
        aria-label="Hapus permanen akun {{ $account->username }}">
        Hapus akun
    </button>
</form>
{{-- AKHIR Tindakan hapus akun secara permanen --}}
