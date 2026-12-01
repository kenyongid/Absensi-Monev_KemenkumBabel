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

function openRejectModal(id) {
    const modal = document.getElementById('rejectModal');
    const form = document.getElementById('rejectForm');
    form.action = '/administration/' + id + '/reject';
    document.getElementById('approver_note').value = '';
    modal.style.display = 'flex';
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    if (modal) modal.style.display = 'none';
}

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeSuratModal();
        closeRejectModal();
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

    const rejectEl = document.getElementById('rejectModal');
    if (rejectEl) {
        rejectEl.addEventListener('click', function(e) {
            if (e.target === this) closeRejectModal();
        });
    }
});
