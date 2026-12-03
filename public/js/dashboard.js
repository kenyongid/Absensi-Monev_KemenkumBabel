function switchTab(tabId) {
    document.querySelectorAll('.tab-pane').forEach(pane => {
        pane.classList.toggle('hidden', pane.id !== tabId);
    });
    document.querySelectorAll('[data-dashboard-tab]').forEach(button => {
        button.setAttribute('aria-pressed', String(button.getAttribute('aria-controls') === tabId));
    });
    document.getElementById('dashboard-division-filter').hidden = tabId === 'tab-monev';
}

function filterPegawaiSearch() {
    const search = document.getElementById('employeeSearchInput').value.toLowerCase().trim();
    const division = document.getElementById('dashboard-division').value;
    document.querySelectorAll('[data-dashboard-attendance]').forEach(table => {
        const searchTerm = table.id === 'tableSemuaPegawai' ? search : '';
        const rows = table.querySelectorAll('tbody tr[data-division]');
        let matches = 0;
        rows.forEach(row => {
            const found = (!division || row.dataset.division === division)
                && (!searchTerm || row.dataset.name.includes(searchTerm) || row.dataset.role.includes(searchTerm));
            row.hidden = !found;
            if (found) matches++;
        });

        let empty = table.querySelector('#noRowsFoundSemua, [data-division-empty]');
        if (!empty && rows.length && matches === 0) {
            empty = table.tBodies[0].insertRow();
            empty.dataset.divisionEmpty = '';
            const cell = empty.insertCell();
            cell.colSpan = table.tHead.rows[0].cells.length;
            cell.className = 'py-8 text-center text-sm text-slate-600';
            cell.textContent = 'Tidak ada pegawai di divisi ini untuk status yang dipilih.';
        }
        empty?.classList.toggle('hidden', matches > 0);
        table.dispatchEvent(new Event('table-filtered'));
    });
}

function resetPegawaiSearch() {
    const search = document.getElementById('employeeSearchInput');
    search.value = '';
    document.getElementById('dashboard-division').value = '';
    filterPegawaiSearch();
    search.focus();
}

document.getElementById('dashboard-division')?.addEventListener('change', filterPegawaiSearch);

function showDashboardPhoto(src, title) {
    const modal = document.getElementById('dashPhotoModal');
    document.getElementById('dashPhotoImg').src = src;
    document.getElementById('dashPhotoTitle').innerText = title;
    modal.style.display = 'flex';
}

function closeDashboardPhoto() {
    const modal = document.getElementById('dashPhotoModal');
    modal.style.display = 'none';
}

function showEmployeeActivities(name, activities) {
    document.getElementById('actModalEmployeeName').textContent = 'Kegiatan Monev: ' + name;
    document.getElementById('actModalCount').textContent = activities.length + ' kegiatan tercatat';
    const container = document.getElementById('actModalContent');
    container.replaceChildren();
    const photoBase = container.dataset.photoBase;
    for (const [index, activity] of activities.entries()) {
        const card = document.createElement('article');
        card.className = 'space-y-2 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm';
        const title = document.createElement('h4');
        title.className = 'font-bold text-indigo-900';
        title.textContent = 'Kegiatan ' + (index + 1) + ' · ' + (activity.time?.slice(0, 5) ?? '—') + ' WIB';
        const description = document.createElement('p');
        description.className = 'whitespace-pre-line';
        description.textContent = activity.activity_description;
        card.append(title, description);
        if (activity.obstacle && activity.obstacle !== 'Tidak ada kendala') {
            const obstacle = document.createElement('p');
            obstacle.className = 'whitespace-pre-line text-amber-900';
            obstacle.textContent = 'Kendala: ' + activity.obstacle;
            card.append(obstacle);
        }
        const photos = document.createElement('div');
        photos.className = 'flex flex-wrap gap-2';
        for (const path of activity.photos ?? []) {
            const url = photoBase + '/' + path.split('/').map(encodeURIComponent).join('/');
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.dashboardPhoto = url + '?original=1';
            button.dataset.photoTitle = 'Bukti foto kegiatan ' + (index + 1);
            button.setAttribute('aria-label', button.dataset.photoTitle);
            const image = document.createElement('img');
            image.src = url;
            image.alt = '';
            image.loading = 'lazy';
            image.className = 'size-16 rounded-lg object-cover';
            button.append(image);
            photos.append(button);
        }
        card.append(photos);
        container.append(card);
    }
    document.getElementById('employeeActivitiesModal').style.display = 'flex';
}

document.addEventListener('click', event => {
    const photo = event.target.closest('[data-dashboard-photo]');
    if (photo) showDashboardPhoto(photo.dataset.dashboardPhoto, photo.dataset.photoTitle);
    const activity = event.target.closest('[data-dashboard-activities]');
    if (activity) showEmployeeActivities(activity.dataset.employee, JSON.parse(activity.dataset.dashboardActivities));
});

function closeEmployeeActivities() {
    const modal = document.getElementById('employeeActivitiesModal');
    if (modal) modal.style.display = 'none';
}

// Close on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDashboardPhoto();
        closeEmployeeActivities();
    }
});

// Close on backdrop click
document.getElementById('dashPhotoModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDashboardPhoto();
    }
});

document.getElementById('employeeActivitiesModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeEmployeeActivities();
    }
});

const attendanceSummary = document.querySelector('[data-attendance-summary]');
if (attendanceSummary) {
    const status = attendanceSummary.querySelector('[data-attendance-status]');
    let refreshing = false;

    async function refreshAttendanceSummary() {
        if (document.hidden || refreshing) return;
        refreshing = true;
        try {
            const response = await fetch(attendanceSummary.dataset.url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Statistik belum tersedia');
            const stats = await response.json();
            attendanceSummary.querySelectorAll('[data-attendance-value]').forEach(value => {
                value.textContent = stats[value.dataset.attendanceValue];
            });
            status.textContent = 'Pembaruan otomatis setiap 30 detik';
        } catch {
            status.textContent = 'Pembaruan tertunda. Kartu menampilkan data terakhir.';
        } finally {
            refreshing = false;
        }
    }

    setInterval(refreshAttendanceSummary, 30_000);
    document.addEventListener('visibilitychange', refreshAttendanceSummary);
}
