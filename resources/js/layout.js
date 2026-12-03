import Swal from 'sweetalert2';

const appIntro = document.querySelector('[data-app-intro]');
if (appIntro) {
    const dismissIntro = () => { appIntro.hidden = true; };
    appIntro.hidden = false;
    setTimeout(dismissIntro, 650);
    for (const event of ['pointerdown', 'keydown', 'submit']) {
        document.addEventListener(event, dismissIntro, { once: true });
    }
}

const logoutForm = document.getElementById('logout-form');
if (logoutForm) {
    let confirmed = false;
    let asking = false;
    logoutForm.addEventListener('submit', async event => {
        if (confirmed) return;
        event.preventDefault();
        if (asking) return;
        asking = true;
        try {
            const { isConfirmed } = await Swal.fire({
                title: 'Keluar dari SAPA?',
                text: 'Anda perlu masuk kembali untuk melanjutkan.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, keluar',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#123775',
                focusCancel: true,
            });
            if (isConfirmed) {
                confirmed = true;
                logoutForm.requestSubmit();
                confirmed = false;
            }
        } finally {
            asking = false;
        }
    });
}

const passwordToggle = document.querySelector('[data-password-toggle]');
if (passwordToggle) {
    const password = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    const icon = passwordToggle.querySelector('i');
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(visible));
        passwordToggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        icon.classList.toggle('fa-eye', !visible);
        icon.classList.toggle('fa-eye-slash', visible);
    });
}

const submitProgress = document.querySelector('[data-submit-progress]');
if (submitProgress) {
    const progressLabel = submitProgress.querySelector('[role="status"]');
    let pendingForm;
    let recoveryTimer;

    function clearSubmitProgress() {
        clearTimeout(recoveryTimer);
        pendingForm?.removeAttribute('aria-busy');
        pendingForm = null;
        submitProgress.hidden = true;
    }

    document.addEventListener('submit', event => {
        const form = event.target;
        const method = event.submitter?.getAttribute('formmethod') || form.method;
        const target = event.submitter?.getAttribute('formtarget') || form.target;
        if (event.defaultPrevented || method.toLowerCase() !== 'post' || (target && target !== '_self')) return;

        if (pendingForm) {
            event.preventDefault();
            return;
        }

        pendingForm = form;
        form.setAttribute('aria-busy', 'true');
        progressLabel.textContent = form.dataset.submitMessage || 'Sedang menyimpan…';
        submitProgress.hidden = false;
        recoveryTimer = setTimeout(clearSubmitProgress, 45_000);
    });

    window.addEventListener('pageshow', clearSubmitProgress);
}

async function refreshPendingLeaveNotice(notifications) {
    const message = notifications.querySelector('[data-notice-message]');
    const badge = notifications.querySelector('[data-notice-count]');
    const link = notifications.querySelector('[data-notice-link]');
    const bell = notifications.querySelector('summary');

    try {
        const response = await fetch(notifications.dataset.url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Notifikasi tidak tersedia');

        const { count } = await response.json();
        badge.hidden = link.hidden = count === 0;
        badge.textContent = count > 99 ? '99+' : count;
        message.textContent = count > 0
            ? `${count} pengajuan cuti atau izin menunggu persetujuan.`
            : 'Tidak ada pengajuan yang menunggu persetujuan.';
        bell.setAttribute('aria-label', count > 0 ? `Notifikasi, ${count} pengajuan menunggu` : 'Notifikasi');
    } catch {
        badge.hidden = link.hidden = true;
        bell.setAttribute('aria-label', 'Notifikasi');
        message.textContent = 'Notifikasi belum dapat dimuat.';
    }
}

function addMobilePagination(table, scrollArea) {
    const mobile = window.matchMedia('(max-width: 767px)');
    const pageSize = 8;
    let currentPage = 1;

    const controls = document.createElement('div');
    controls.className = 'table-pages';
    controls.hidden = true;
    controls.innerHTML = '<button type="button">Sebelumnya</button><span aria-live="polite"></span><button type="button">Berikutnya</button>';
    scrollArea.after(controls);

    const [previous, status, next] = controls.children;
    const rows = Array.from(table.tBodies).flatMap(body => Array.from(body.rows))
        .filter(row => row.cells.length > 1);

    function render() {
        const visible = rows.filter(row => row.style.display !== 'none' && !row.hidden && !row.classList.contains('hidden'));
        const pageCount = Math.max(1, Math.ceil(visible.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const firstRow = (currentPage - 1) * pageSize;
        const pageRows = new Set(visible.slice(firstRow, firstRow + pageSize));

        rows.forEach(row => row.classList.toggle('is-outside-page', mobile.matches && !pageRows.has(row)));
        controls.hidden = !mobile.matches || pageCount < 2;
        previous.disabled = currentPage === 1;
        next.disabled = currentPage === pageCount;
        status.textContent = `Halaman ${currentPage} dari ${pageCount}`;
    }

    previous.addEventListener('click', () => {
        currentPage--;
        render();
    });
    next.addEventListener('click', () => {
        currentPage++;
        render();
    });
    table.addEventListener('table-filtered', () => {
        currentPage = 1;
        render();
    });
    mobile.addEventListener('change', render);
    render();
}

document.querySelectorAll('.app-content table').forEach(table => {
    let scrollArea = table.parentElement;
    if (!scrollArea.matches('.overflow-x-auto, .table-scroll')) {
        scrollArea = document.createElement('div');
        scrollArea.className = 'table-scroll';
        table.before(scrollArea);
        scrollArea.append(table);
    }

    if (table.hasAttribute('data-mobile-pages')) addMobilePagination(table, scrollArea);
});

const sidebar = document.getElementById('app-sidebar');
const sidebarDrawer = document.getElementById('app-sidebar-drawer');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
if (sidebar && sidebarDrawer && sidebarToggle) {
    const sidebarKey = 'kemenkum.sidebar.closed';
    const mobileSidebar = window.matchMedia('(max-width: 767px)');

    const setToggleState = open => {
        sidebarToggle.setAttribute('aria-expanded', String(open));
        sidebarToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    };

    try {
        sidebar.hidden = sessionStorage.getItem(sidebarKey) === 'true';
    } catch {
        // Desktop opens by default if session storage is unavailable.
    }

    const syncSidebar = () => {
        if (!mobileSidebar.matches && sidebarDrawer.open) sidebarDrawer.close();
        sidebarToggle.setAttribute('aria-controls', mobileSidebar.matches ? sidebarDrawer.id : sidebar.id);
        setToggleState(mobileSidebar.matches ? sidebarDrawer.open : !sidebar.hidden);
    };

    sidebarToggle.hidden = false;
    syncSidebar();
    mobileSidebar.addEventListener('change', syncSidebar);
    sidebarDrawer.addEventListener('close', syncSidebar);
    sidebarDrawer.addEventListener('click', event => {
        if (event.target !== sidebarDrawer) return;
        const rect = sidebarDrawer.getBoundingClientRect();
        if (event.clientX > rect.right) sidebarDrawer.close();
    });

    sidebarToggle.addEventListener('click', () => {
        if (mobileSidebar.matches) {
            if (sidebarDrawer.open) {
                sidebarDrawer.close();
            } else {
                sidebarDrawer.showModal();
            }
            syncSidebar();
            return;
        }

        sidebar.hidden = !sidebar.hidden;
        syncSidebar();
        try {
            sessionStorage.setItem(sidebarKey, String(sidebar.hidden));
        } catch {
            // Sidebar can still be toggled if session storage is unavailable.
        }
    });
}

const notifications = document.querySelector('[data-notifications]');
if (notifications) {
    if (notifications.dataset.url) {
        let pendingRefresh;
        const refresh = () => {
            pendingRefresh ??= refreshPendingLeaveNotice(notifications).finally(() => {
                pendingRefresh = undefined;
            });
        };
        refresh();
        notifications.addEventListener('toggle', () => {
            if (notifications.open) refresh();
        });
    }

    document.addEventListener('click', event => {
        if (notifications.open && !notifications.contains(event.target)) notifications.open = false;
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !notifications.open) return;
        notifications.open = false;
        notifications.querySelector('summary').focus();
    });
}
