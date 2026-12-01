let currentStream = null;
let userLat = null;
let userLng = null;
const { latitude, longitude, radius, calibrateUrl, wfa } = document.currentScript.dataset;
const officeLat = Number(latitude);
const officeLng = Number(longitude);
const officeRadius = Number(radius);

function refreshAttendanceLocation() {
    const badge = document.getElementById('locationStatusBadge');
    if (!badge) return;
    badge.textContent = 'Mendeteksi lokasi GPS…';

    function showLocationError(message) {
        badge.textContent = message;
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'app-action';
        retry.textContent = 'Coba lagi';
        retry.addEventListener('click', refreshAttendanceLocation);
        badge.append(retry);
    }

    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                userLat = position.coords.latitude;
                userLng = position.coords.longitude;

                // Fill hidden inputs
                const latIn = document.getElementById('latIn');
                const lngIn = document.getElementById('lngIn');
                const latOut = document.getElementById('latOut');
                const lngOut = document.getElementById('lngOut');
                if (latIn) latIn.value = userLat;
                if (lngIn) lngIn.value = userLng;
                if (latOut) latOut.value = userLat;
                if (lngOut) lngOut.value = userLng;

                // Calculate distance to office
                const distance = calculateDistance(userLat, userLng, officeLat, officeLng);
                if (wfa === 'true' || distance <= officeRadius) {
                    badge.className = "flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200";
                    badge.textContent = wfa === 'true'
                        ? 'Lokasi GPS terdeteksi untuk WFA'
                        : `Dalam Area Kantor (${distance}m dari pusat kantor)`;
                } else {
                    badge.className = "flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200";
                    badge.innerHTML = `
                        <div class="flex items-center gap-1.5">
                            <span class="size-2 rounded-full bg-rose-500"></span> 
                            <span>Di Luar Area Kantor (${distance}m, toleransi ${officeRadius}m)</span>
                        </div>
                        ${calibrateUrl ? `<button type="button" onclick="calibrateToMyLocation()" class="px-2.5 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold text-[11px] shadow transition flex items-center gap-1">
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            Set Kantor ke GPS Saya
                        </button>` : ''}
                    `;
                }
            },
            function(error) {
                showLocationError(error.code === 1
                    ? 'Izinkan akses lokasi di pengaturan browser.'
                    : 'Lokasi belum terdeteksi. Pastikan GPS aktif.');
            },
            { enableHighAccuracy: true, timeout: 15000 }
        );
    } else {
        badge.textContent = 'GPS tidak tersedia. Buka aplikasi melalui HTTPS.';
    }
}

document.addEventListener('DOMContentLoaded', refreshAttendanceLocation);

for (const correction of document.querySelectorAll('[data-camera-correction]')) {
    const video = document.getElementById(correction.dataset.cameraCorrection);
    const updateOrientation = () => {
        video.classList.toggle('attendance-camera-corrected', correction.checked);
    };
    correction.addEventListener('change', updateOrientation);
    window.addEventListener('pageshow', updateOrientation);
    updateOrientation();
}

// Aktifkan kamera langsung dari browser
async function initCamera(videoId, placeholderId, guideId, previewId, inputId, submitBtnId) {
    const video = document.getElementById(videoId);
    const placeholder = document.getElementById(placeholderId);
    const guide = document.getElementById(guideId);
    const preview = document.getElementById(previewId);

    // Periksa ketersediaan MediaDevices (HTTPS / Localhost constraint)
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        alert("Kamera memerlukan koneksi HTTPS di HP. Buka aplikasi melalui alamat HTTPS.");
        return;
    }

    try {
        if (currentStream) {
            currentStream.getTracks().forEach(track => track.stop());
        }

        // Coba resolusi ideal, jika gagal coba constraint dasar
        let stream;
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: "user", width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false
            });
        } catch(e) {
            stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
        }

        currentStream = stream;
        video.srcObject = stream;
        const correction = document.querySelector(`[data-camera-correction="${videoId}"]`);
        if (correction) correction.disabled = false;
        video.classList.remove('hidden');
        if (placeholder) placeholder.classList.add('hidden');
        if (guide) guide.classList.remove('hidden');
        if (preview) preview.classList.add('hidden');
        document.getElementById(inputId).value = "";
        document.getElementById(submitBtnId).disabled = true;
    } catch (err) {
        console.error("Camera error:", err);
        alert("Kamera tidak dapat dibuka. Periksa izin kamera di browser.");
    }
}

// Take Snapshot Face Photo from WebRTC Stream
function takeSnapshot(videoId, canvasId, previewId, inputId, submitBtnId, guideId) {
    const video = document.getElementById(videoId);
    const canvas = document.getElementById(canvasId);
    const preview = document.getElementById(previewId);
    const input = document.getElementById(inputId);
    const guide = document.getElementById(guideId);

    if (!video.srcObject?.active || !video.videoWidth) {
        alert("Aktifkan kamera dan tunggu hingga gambar tampil sebelum mengambil foto.");
        return;
    }

    const scale = Math.min(1, 720 / Math.max(video.videoWidth, video.videoHeight));
    canvas.width = Math.round(video.videoWidth * scale);
    canvas.height = Math.round(video.videoHeight * scale);
    const ctx = canvas.getContext('2d');
    if (video.classList.contains('attendance-camera-corrected')) {
        ctx.setTransform(-1, 0, 0, 1, canvas.width, 0);
    }
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
    input.value = dataUrl;
    preview.src = dataUrl;
    const correction = document.querySelector(`[data-camera-correction="${videoId}"]`);
    if (correction) correction.disabled = true;
    preview.classList.remove('hidden');
    video.classList.add('hidden');
    currentStream.getTracks().forEach(track => track.stop());
    currentStream = null;
    video.srcObject = null;
    if (guide) guide.classList.add('hidden');

    if (submitBtnId) {
        const btnSubmit = document.getElementById(submitBtnId);
        if (btnSubmit) btnSubmit.disabled = false;
    }
}

// Haversine distance in meters
function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return Math.round(R * c);
}

// Kendala Character Counter Validation (MIN 100 CHARS)
function checkObstacleLength(textarea) {
    const length = textarea.value.trim().length;
    const counter = document.getElementById('charCount');
    if (length >= 100) {
        counter.className = "text-xs font-semibold text-emerald-600";
        counter.innerText = `${length} karakter (Memenuhi syarat minimal)`;
    } else {
        counter.className = "text-xs font-semibold text-red-500";
        counter.innerText = `${length} / 100 karakter minimum`;
    }
}

// Preview Activity Photos (max 3)
function previewActivityPhotos(input) {
    const container = document.getElementById('activityPhotosPreview');
    container.innerHTML = '';
    if (input.files.length > 3) {
        alert("Maksimal hanya dapat mengunggah 3 foto kegiatan.");
        input.value = '';
        return;
    }
    Array.from(input.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = "size-16 rounded object-cover border-2 border-indigo-300";
            container.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
}

// Quick GPS Calibration to Current Location
function calibrateToMyLocation() {
    if (!calibrateUrl || userLat === null || userLng === null) {
        alert("Koordinat GPS perangkat Anda belum terdeteksi. Harap izinkan akses lokasi pada browser Anda.");
        return;
    }

    if (!confirm("Apakah Anda sedang berada di kantor dan ingin menetapkan titik kantor ke posisi GPS Anda saat ini?\nLatitude: " + userLat + "\nLongitude: " + userLng)) {
        return;
    }

    fetch(calibrateUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({
            latitude: userLat,
            longitude: userLng
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Titik kantor telah diperbarui.');
            window.location.reload();
        } else {
            alert("Gagal mengalibrasi: " + (data.message || 'Terjadi kesalahan'));
        }
    })
    .catch(err => {
        alert("Gagal menghubungi server: " + err.message);
    });
}

// Modal Photo Preview (Fixed Closing, Escape & Backdrop Support)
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

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closePhotoModal();
});

// Close modal on backdrop click
document.addEventListener('DOMContentLoaded', function() {
    const photoModalEl = document.getElementById('photoModal');
    if (photoModalEl) {
        photoModalEl.addEventListener('click', function(e) {
            if (e.target === this) closePhotoModal();
        });
    }
});

// Preview Monev Activity Photos (max 3)
function previewMonevPhotos(input) {
    const container = document.getElementById('monevPhotosPreview');
    if (!container) return;
    container.innerHTML = '';
    if (input.files.length > 3) {
        alert("Maksimal hanya dapat melampirkan 3 foto kegiatan.");
        input.value = '';
        return;
    }
    Array.from(input.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = "size-16 rounded object-cover border-2 border-indigo-300 shadow-sm";
            container.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
}

for (const form of document.querySelectorAll('#formCheckIn, #formCheckOut')) {
    form.addEventListener('submit', event => {
        if (!form.elements.photo.value || !form.elements.latitude.value || !form.elements.longitude.value) {
            event.preventDefault();
            alert('Pastikan foto wajah sudah diambil dan GPS berhasil mendeteksi lokasi.');
        }
    });
}

const shiftInput = document.getElementById('securityShift');
if (shiftInput) {
    const form = shiftInput.form;
    const options = Object.fromEntries(Array.from(shiftInput.options)
        .filter(option => option.value)
        .map(option => [option.value, option.textContent.trim()]));
    let choosingShift = false;

    form.addEventListener('submit', async event => {
        if (event.defaultPrevented || (!shiftInput.disabled && shiftInput.value)) return;
        event.preventDefault();
        if (choosingShift) return;

        if (!window.Swal?.fire) {
            document.getElementById('shiftFallback').hidden = false;
            shiftInput.disabled = false;
            shiftInput.required = true;
            shiftInput.focus();
            return;
        }

        choosingShift = true;
        try {
            const result = await Swal.fire({
                title: 'Pilih shift Satpam',
                input: 'select',
                inputOptions: options,
                inputPlaceholder: 'Pilih shift',
                customClass: { popup: 'attendance-shift-popup' },
                inputValidator: value => value ? undefined : 'Pilih shift terlebih dahulu.',
                showCancelButton: true,
                confirmButtonText: 'Kirim absen masuk',
                cancelButtonText: 'Batal',
            });

            if (result.isConfirmed) {
                shiftInput.disabled = false;
                shiftInput.value = result.value;
                form.requestSubmit(event.submitter || undefined);
            }
        } finally {
            choosingShift = false;
        }
    });

    window.addEventListener('pageshow', () => {
        if (document.getElementById('shiftFallback').hidden) {
            shiftInput.value = '';
            shiftInput.disabled = true;
        }
    });
}
