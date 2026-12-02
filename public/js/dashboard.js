function switchTab(tabId) {
    document.querySelectorAll('.tab-pane').forEach(pane => {
        pane.classList.toggle('hidden', pane.id !== tabId);
    });
    document.querySelectorAll('[data-dashboard-tab]').forEach(button => {
        button.setAttribute('aria-pressed', String(button.getAttribute('aria-controls') === tabId));
    });
}

function filterPegawaiSearch() {
    const table = document.getElementById('tableSemuaPegawai');
    const search = document.getElementById('employeeSearchInput').value.toLowerCase().trim();
    let matches = 0;
    table.querySelectorAll('.pegawai-row').forEach(row => {
        const found = row.dataset.name.includes(search) || row.dataset.role.includes(search);
        row.style.display = found ? '' : 'none';
        if (found) matches++;
    });
    document.getElementById('noRowsFoundSemua')?.classList.toggle('hidden', matches > 0);
    table.dispatchEvent(new Event('table-filtered'));
}

function resetPegawaiSearch() {
    const search = document.getElementById('employeeSearchInput');
    search.value = '';
    filterPegawaiSearch();
    search.focus();
}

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
