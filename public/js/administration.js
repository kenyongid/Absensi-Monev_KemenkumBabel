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
