function openSuratModal(src, title) {
    const modal = document.getElementById('suratModal');
    document.getElementById('suratModalImg').src = src;
    document.getElementById('suratModalTitle').innerText = title;
    document.getElementById('suratDownloadBtn').href = src;
    modal.style.display = 'flex';
}

function closeSuratModal() {
    const modal = document.getElementById('suratModal');
    if (modal) modal.style.display = 'none';
}

function openRejectModal(url) {
    const modal = document.getElementById('rejectModal');
    const form = document.getElementById('rejectForm');
    form.reset();
    form.action = url;
    modal.showModal();
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    if (modal?.open) modal.close();
}

const leaveConfirmations = {
    approve: {
        title: 'Setujui pengajuan ini?',
        text: 'Pengajuan akan disetujui dan rekap presensi akan diperbarui.',
        confirm: 'Ya, setujui',
        buttonClass: 'app-action-success',
    },
    delete: {
        title: 'Hapus pengajuan ini?',
        text: 'Pengajuan dan lampirannya akan dihapus.',
        confirm: 'Ya, hapus',
        buttonClass: 'app-action-danger',
    },
    cancel: {
        title: 'Batalkan pengajuan ini?',
        text: 'Pengajuan ini akan ditarik dari daftar persetujuan.',
        confirm: 'Ya, batalkan',
        buttonClass: 'app-action-danger',
    },
};

document.querySelectorAll('form[data-leave-confirm]').forEach(form => {
    const action = leaveConfirmations[form.dataset.leaveConfirm];
    if (!action) return;
    let asking = false;
    let confirmed = false;

    form.addEventListener('submit', async event => {
        if (event.defaultPrevented || confirmed) return;
        event.preventDefault();
        if (asking || form.querySelector('button[type="submit"]')?.disabled) return;
        asking = true;

        try {
            const accepted = window.Swal?.fire
                ? (await window.Swal.fire({
                    title: action.title,
                    text: action.text,
                    icon: action.buttonClass === 'app-action-success' ? 'question' : 'warning',
                    showCancelButton: true,
                    confirmButtonText: action.confirm,
                    cancelButtonText: 'Kembali',
                    focusCancel: true,
                    buttonsStyling: false,
                    customClass: {
                        actions: 'leave-confirm-actions',
                        confirmButton: `app-action ${action.buttonClass}`,
                        cancelButton: 'app-action app-action-secondary',
                    },
                })).isConfirmed
                : window.confirm(action.title);
            if (accepted) {
                confirmed = true;
                form.requestSubmit(event.submitter || undefined);
            }
        } finally {
            confirmed = false;
            asking = false;
        }
    });
});

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeSuratModal();
    }
});

// Close on backdrop click
document.addEventListener('DOMContentLoaded', function() {
    const suratEl = document.getElementById('suratModal');
    if (suratEl) {
        suratEl.addEventListener('click', function(e) {
            if (e.target === this) closeSuratModal();
        });
    }

    const rejectDialog = document.getElementById('rejectModal');
    rejectDialog?.addEventListener('click', event => {
        if (event.target === rejectDialog) closeRejectModal();
    });
});
