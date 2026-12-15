import Swal from 'sweetalert2';

const outsourcingCompany = document.querySelector('[data-outsourcing-company]');
if (outsourcingCompany) {
    const companyInput = outsourcingCompany.querySelector('input');
    const status = companyInput.form.elements.namedItem('status');
    const systemRole = companyInput.form.elements.namedItem('system_role');

    function syncOutsourcingCompany() {
        const visible = status.value === outsourcingCompany.dataset.outsourcingStatus || systemRole.value === 'outsourcing';
        outsourcingCompany.hidden = !visible;
        companyInput.disabled = !visible;
        companyInput.required = visible;
    }

    status.addEventListener('change', syncOutsourcingCompany);
    systemRole.addEventListener('change', syncOutsourcingCompany);
    window.addEventListener('pageshow', syncOutsourcingCompany);
    syncOutsourcingCompany();
}

const appIntro = document.querySelector('[data-app-intro]');
if (appIntro) {
    const dismissIntro = () => { appIntro.hidden = true; };
    appIntro.hidden = false;
    playLoginTone();
    setTimeout(dismissIntro, 1000);
    for (const event of ['pointerdown', 'keydown', 'submit']) {
        document.addEventListener(event, dismissIntro, { once: true });
    }
}
if (document.querySelector('[data-login-failure]')) playLoginTone(true);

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
                title: 'Keluar dari PARAI?',
                text: 'Anda perlu masuk kembali untuk melanjutkan.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, keluar',
                cancelButtonText: 'Batal',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'app-action',
                    cancelButton: 'app-action app-action-secondary',
                    actions: 'app-logout-actions',
                },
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

    function clearProgress() {
        clearTimeout(recoveryTimer);
        pendingForm?.removeAttribute('aria-busy');
        pendingForm = null;
        submitProgress.hidden = true;
    }

    function showProgress(message) {
        clearTimeout(recoveryTimer);
        progressLabel.textContent = message;
        submitProgress.hidden = false;
        recoveryTimer = setTimeout(clearProgress, 45_000);
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('a[href]');
        if (!link || link.getAttribute('href').startsWith('#') || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const destination = new URL(link.href, location.href);
        if (destination.origin !== location.origin || !['http:', 'https:'].includes(destination.protocol)) return;
        if (destination.pathname === location.pathname && destination.search === location.search && destination.hash) return;

        showProgress('Membuka halaman…');
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        const method = event.submitter?.getAttribute('formmethod') || form.method;
        const target = event.submitter?.getAttribute('formtarget') || form.target;
        if (event.defaultPrevented || (target && target !== '_self')) return;
        if (method.toLowerCase() === 'get') {
            showProgress('Membuka halaman…');
            return;
        }
        if (method.toLowerCase() !== 'post') return;

        if (pendingForm) {
            event.preventDefault();
            return;
        }

        pendingForm = form;
        form.setAttribute('aria-busy', 'true');
        showProgress(form.dataset.submitMessage || 'Sedang menyimpan…');
    });

    window.addEventListener('pageshow', clearProgress);
}

async function playLoginTone(failed = false) {
    const Audio = window.AudioContext || window.webkitAudioContext;
    if (!Audio) return;

    try {
        const audio = new Audio();
        if (audio.state === 'suspended') {
            const timer = setTimeout(() => { audio.close().catch(() => {}); }, 350);
            try {
                await audio.resume();
            } finally {
                clearTimeout(timer);
            }
        }
        if (audio.state !== 'running') return;
        const start = audio.currentTime;
        const notes = failed ? [
            { frequency: 310, offset: 0, duration: .085 },
            { frequency: 225, offset: .115, duration: .205 },
        ] : [
            { frequency: 523.25, offset: 0, duration: .36 },
            { frequency: 659.25, offset: .16, duration: .40 },
            { frequency: 783.99, offset: .32, duration: .50 },
            { frequency: 1046.50, offset: .52, duration: .48 },
        ];
        notes.forEach(({ frequency, offset, duration }, index) => {
            const tone = audio.createOscillator();
            if (failed) tone.type = 'square';
            const volume = audio.createGain();
            const onset = start + offset;
            const end = onset + duration;
            tone.frequency.value = frequency;
            volume.gain.setValueAtTime(0, onset);
            if (failed) {
                tone.frequency.setValueAtTime(frequency, onset);
                tone.frequency.exponentialRampToValueAtTime(frequency * .8, end);
                volume.gain.linearRampToValueAtTime(.018, onset + .006);
                volume.gain.setValueAtTime(.018, end - .025);
            } else {
                volume.gain.linearRampToValueAtTime(.035, onset + .025);
            }
            volume.gain.exponentialRampToValueAtTime(.001, end);
            tone.connect(volume).connect(audio.destination);
            if (index === notes.length - 1) {
                tone.addEventListener('ended', () => { audio.close().catch(() => {}); }, { once: true });
            }
            tone.start(onset);
            tone.stop(end);
        });
    } catch {
        // Audio support is optional.
    }
}

// AWAL Pemuatan angka lonceng dan tautan antrean persetujuan
async function refreshReviewNotices(notifications) {
    const message = notifications.querySelector('[data-notice-message]');
    const badge = notifications.querySelector('[data-notice-count]');
    const bell = notifications.querySelector('summary');
    let counts = null;

    try {
        const response = await fetch(notifications.dataset.url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Notifikasi tidak tersedia');

        counts = await response.json();
    } catch {
        // Tampilkan pesan kegagalan dan coba lagi pada siklus pembaruan berikutnya.
    }

    let total = 0;
    for (const item of notifications.querySelectorAll('[data-notice-item]')) {
        const count = counts?.[item.dataset.noticeItem] ?? 0;
        item.hidden = count === 0;
        item.querySelector('[data-notice-item-count]').textContent = count;
        total += count;
    }
    badge.hidden = total === 0;
    badge.textContent = total > 99 ? '99+' : total;
    bell.setAttribute('aria-label', total > 0 ? `Notifikasi, ${total} pengajuan menunggu` : 'Notifikasi');
    const status = counts ? (total > 0 ? `${total} pengajuan menunggu persetujuan.` : 'Tidak ada pengajuan yang menunggu persetujuan.')
        : 'Notifikasi belum dapat dimuat.';
    if (message.textContent !== status) message.textContent = status;
}
// AKHIR Pemuatan angka lonceng dan tautan antrean persetujuan

function addMobilePagination(table, scrollArea) {
    const mobile = window.matchMedia('(max-width: 767px)');
    const pageSize = 8;
    let currentPage = 1;

    const controls = document.createElement('nav');
    controls.className = 'table-pages';
    controls.setAttribute('aria-label', 'Halaman daftar pegawai');
    controls.hidden = true;
    controls.innerHTML = '<button type="button">Sebelumnya</button><span class="table-pages-position" aria-hidden="true"></span><button type="button">Berikutnya</button><span class="table-pages-count" aria-live="polite"></span>';
    scrollArea.after(controls);

    const [previous, position, next, count] = controls.children;
    const rows = Array.from(table.tBodies).flatMap(body => Array.from(body.rows))
        .filter(row => row.cells.length > 1);

    function render() {
        const visible = rows.filter(row => row.style.display !== 'none' && !row.hidden && !row.classList.contains('hidden'));
        const pageCount = Math.max(1, Math.ceil(visible.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const firstRow = (currentPage - 1) * pageSize;
        const pageRows = new Set(visible.slice(firstRow, firstRow + pageSize));

        rows.forEach(row => row.classList.toggle('is-outside-page', mobile.matches && !pageRows.has(row)));
        controls.hidden = !mobile.matches || visible.length === 0;
        controls.classList.toggle('table-pages-single', pageCount === 1);
        previous.disabled = currentPage === 1;
        next.disabled = currentPage === pageCount;
        position.textContent = `${currentPage} / ${pageCount}`;
        count.textContent = visible.length
            ? `${firstRow + 1}–${Math.min(firstRow + pageSize, visible.length)} dari ${visible.length} pegawai`
            : '0 pegawai';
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
            pendingRefresh ??= refreshReviewNotices(notifications).finally(() => {
                pendingRefresh = undefined;
            });
        };
        refresh();
        notifications.addEventListener('toggle', () => {
            if (notifications.open) refresh();
        });
        // Jaga angka tetap mutakhir selama pemantau aktif di halaman.
        const refreshWhenVisible = () => {
            if (document.visibilityState === 'visible') refresh();
        };
        window.setInterval(refreshWhenVisible, 60_000);
        document.addEventListener('visibilitychange', refreshWhenVisible);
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
