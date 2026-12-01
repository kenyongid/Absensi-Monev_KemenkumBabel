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
    document.getElementById('actModalEmployeeName').innerText = "Kegiatan Monev: " + name;
    document.getElementById('actModalCount').innerText = "Total: " + activities.length + " dari maksimal 10 kegiatan tercatat hari ini";

    const container = document.getElementById('actModalContent');
    container.innerHTML = '';

    if (!activities || activities.length === 0) {
        container.innerHTML = '<div class="text-center py-8 text-gray-400 text-xs">Pegawai belum mencatat kegiatan pekerjaan hari ini.</div>';
    } else {
        activities.forEach((act, idx) => {
            let photosHtml = '';
            if (act.photos && act.photos.length > 0) {
                photosHtml = `
                    <div class="pt-2">
                        <span class="font-semibold text-gray-600 text-xs block mb-1">Bukti Foto (${act.photos.length} Foto):</span>
                        <div class="flex flex-wrap gap-2">
                            ${act.photos.map(p => `
                                <img src="/storage/${p}" class="size-16 rounded-lg object-cover border-2 border-indigo-200 cursor-pointer hover:opacity-90 shadow-sm"
                                     onclick="showDashboardPhoto('/storage/${p}', 'Bukti Foto Kegiatan #${idx + 1}')">
                            `).join('')}
                        </div>
                    </div>
                `;
            }

            const card = document.createElement('div');
            card.className = "bg-gray-50 rounded-xl p-3.5 border border-gray-200 text-xs space-y-1.5";
            card.innerHTML = `
                <div class="flex items-center justify-between pb-1 border-b border-gray-200">
                    <span class="font-bold px-2.5 py-0.5 rounded-lg bg-indigo-600 text-white">Kegiatan #${idx + 1}</span>
                    <span class="text-indigo-900 font-bold">Jam ${act.time ? act.time.substring(0, 5) : '-'} WIB</span>
                </div>
                <div class="text-gray-800">
                    <span class="font-bold text-gray-700">Uraian Tugas:</span>
                    <p class="mt-0.5 leading-relaxed bg-white p-2 rounded-lg border border-gray-200">${act.activity_description}</p>
                </div>
                ${act.obstacle && act.obstacle !== 'Tidak ada kendala' ? `
                    <div class="text-amber-900 bg-amber-50/70 p-2 rounded-lg border border-amber-200">
                        <span class="font-bold">Kendala:</span> ${act.obstacle}
                    </div>
                ` : ''}
                ${photosHtml}
            `;
            container.appendChild(card);
        });
    }

    document.getElementById('employeeActivitiesModal').style.display = 'flex';
}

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
