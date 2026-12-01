function loadMonevDetail(id) {
    fetch(`/attendance/${id}/monev`)
        .then(res => res.json())
        .then(data => {
            document.getElementById('mPegawaiName').innerText = data.name;
            document.getElementById('mPegawaiRole').innerText = data.role;
            document.getElementById('mDate').innerText = data.date;
            document.getElementById('mTimes').innerText = `${data.check_in_time} WIB - ${data.check_out_time} WIB`;
            
            const totalCount = data.total_activities || (data.activities ? data.activities.length : 0);
            document.getElementById('mTotalActivities').innerText = `${totalCount} Kegiatan`;

            const container = document.getElementById('mActivitiesList');
            container.innerHTML = '';

            if (data.activities && data.activities.length > 0) {
                data.activities.forEach(act => {
                    let photosHtml = '';
                    if (act.photos && act.photos.length > 0) {
                        photosHtml = `
                            <div class="pt-2">
                                <span class="font-semibold text-gray-600 text-xs block mb-1">Bukti Foto:</span>
                                <div class="flex flex-wrap gap-2">
                                    ${act.photos.map(p => `
                                        <img src="${p}" class="size-16 rounded-lg object-cover border-2 border-indigo-200 cursor-pointer hover:opacity-90 shadow-sm"
                                             onclick="openPhotoModal('${p}', 'Bukti Foto Kegiatan #${act.index}')">
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    }

                    const card = document.createElement('div');
                    card.className = "bg-gray-50 rounded-xl p-3.5 border border-gray-200 text-xs space-y-1.5";
                    card.innerHTML = `
                        <div class="flex items-center justify-between pb-1 border-b border-gray-200">
                            <span class="font-bold px-2 py-0.5 rounded bg-indigo-600 text-white">Kegiatan #${act.index}</span>
                            <span class="text-gray-500 font-medium">Jam ${act.time} WIB</span>
                        </div>
                        <div class="text-gray-800">
                            <span class="font-bold text-gray-700">Uraian:</span>
                            <p class="mt-0.5 leading-relaxed">${act.activity_description}</p>
                        </div>
                        ${act.obstacle && act.obstacle !== 'Tidak ada kendala' ? `
                            <div class="text-amber-900 bg-amber-50/70 p-2 rounded border border-amber-200">
                                <span class="font-bold">Kendala:</span> ${act.obstacle}
                            </div>
                        ` : ''}
                        ${photosHtml}
                    `;
                    container.appendChild(card);
                });
            } else if (data.monev_activity && data.monev_activity !== 'Belum ada uraian aktivitas.') {
                // Fallback legacy display
                const card = document.createElement('div');
                card.className = "bg-gray-50 rounded-xl p-3.5 border text-xs space-y-1.5";
                card.innerHTML = `
                    <div class="text-gray-800"><span class="font-bold">Uraian:</span> ${data.monev_activity}</div>
                    <div class="text-amber-900"><span class="font-bold">Kendala:</span> ${data.monev_obstacle}</div>
                `;
                container.appendChild(card);
            } else {
                container.innerHTML = '<div class="text-center py-6 text-gray-400 text-xs">Belum ada kegiatan monev yang dicatat pada tanggal ini.</div>';
            }

            document.getElementById('monevModal').style.display = 'flex';
        })
        .catch(err => {
            alert('Gagal memuat data monev: ' + err.message);
        });
}

function closeMonevModal() {
    const modal = document.getElementById('monevModal');
    if (modal) modal.style.display = 'none';
}

function openPhotoModal(src, title) {
    const modal = document.getElementById('photoModal');
    document.getElementById('photoModalImg').src = src;
    document.getElementById('photoModalTitle').innerText = title;
    modal.style.display = 'flex';
}

function closePhotoModal() {
    const modal = document.getElementById('photoModal');
    if (modal) modal.style.display = 'none';
}

// Close modals on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePhotoModal();
        closeMonevModal();
    }
});

// Close on backdrop click
document.addEventListener('DOMContentLoaded', function() {
    const monevEl = document.getElementById('monevModal');
    if (monevEl) {
        monevEl.addEventListener('click', function(e) {
            if (e.target === this) closeMonevModal();
        });
    }

    const photoEl = document.getElementById('photoModal');
    if (photoEl) {
        photoEl.addEventListener('click', function(e) {
            if (e.target === this) closePhotoModal();
        });
    }
});
