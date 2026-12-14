const monevForm = document.getElementById('monev-form');
if (monevForm) {
    const video = document.getElementById('monev-camera');
    const toggle = document.getElementById('monev-camera-toggle');
    const switchCamera = document.getElementById('monev-camera-switch');
    const correctMirror = document.getElementById('monev-camera-correct');
    const capture = document.getElementById('monev-camera-capture');
    const status = document.getElementById('monev-camera-status');
    const previews = document.getElementById('monev-photo-previews');
    const photos = new Map();
    const mirrorCorrections = new Set();
    const maxPhotos = 3;
    let facing = 'environment';
    let opening = false;
    let capturing = false;
    let cameraRequest = 0;

    function updateCameraControls() {
        const active = Boolean(video.srcObject?.active);
        video.hidden = !active;
        toggle.textContent = active ? 'Tutup kamera' : 'Buka kamera';
        toggle.disabled = opening;
        switchCamera.hidden = !active;
        correctMirror.hidden = !active;
        const corrected = active && mirrorCorrections.has(facing);
        correctMirror.setAttribute('aria-pressed', String(corrected));
        video.classList.toggle('is-mirror-corrected', corrected);
        capture.hidden = !active;
        capture.disabled = !active || capturing || photos.size >= maxPhotos || !video.videoWidth;
    }

    function closeCamera() {
        cameraRequest++;
        opening = false;
        video.srcObject?.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        updateCameraControls();
    }

    async function openCamera(direction, allowDefault = false) {
        closeCamera();
        if (!navigator.mediaDevices?.getUserMedia) {
            status.textContent = 'Kamera memerlukan browser yang mendukung kamera dan akses melalui HTTPS.';
            return;
        }

        const request = cameraRequest;
        opening = true;
        updateCameraControls();
        status.textContent = 'Membuka kamera…';

        try {
            let stream;
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { exact: direction } }, audio: false,
                });
            } catch (error) {
                if (!allowDefault || !['NotFoundError', 'OverconstrainedError'].includes(error.name)) throw error;
                if (request !== cameraRequest) return;
                stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            }

            if (request !== cameraRequest) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }

            facing = stream.getVideoTracks()[0].getSettings().facingMode || direction;
            video.srcObject = stream;
            status.textContent = 'Arahkan kamera, lalu tekan Ambil foto.';
        } catch (error) {
            if (request !== cameraRequest) return;
            if (error.name === 'NotAllowedError') {
                status.textContent = 'Izinkan akses kamera di pengaturan browser, lalu coba lagi.';
            } else if (!allowDefault && ['NotFoundError', 'OverconstrainedError'].includes(error.name)) {
                status.textContent = 'Kamera lainnya tidak tersedia di perangkat ini. Buka kembali kamera untuk melanjutkan.';
            } else {
                status.textContent = 'Kamera tidak dapat dibuka. Periksa sambungan kamera atau tutup aplikasi lain yang sedang memakainya.';
            }
        } finally {
            if (request === cameraRequest) {
                opening = false;
                updateCameraControls();
            }
        }
    }

    toggle.addEventListener('click', () => {
        if (video.srcObject?.active) {
            closeCamera();
            status.textContent = '';
        } else {
            openCamera(facing, true);
        }
    });

    switchCamera.addEventListener('click', () => openCamera(facing === 'environment' ? 'user' : 'environment'));
    correctMirror.addEventListener('click', () => {
        if (mirrorCorrections.has(facing)) {
            mirrorCorrections.delete(facing);
        } else {
            mirrorCorrections.add(facing);
        }
        updateCameraControls();
    });
    video.addEventListener('loadeddata', updateCameraControls);
    window.addEventListener('pagehide', closeCamera);

    capture.addEventListener('click', async () => {
        if (capture.disabled || video.readyState < 2) return;

        capturing = true;
        updateCameraControls();
        try {
            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 960 / Math.max(video.videoWidth, video.videoHeight));
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            const context = canvas.getContext('2d');
            if (mirrorCorrections.has(facing)) {
                context.setTransform(-1, 0, 0, 1, canvas.width, 0);
            }
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            const photo = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.8));
            if (!photo || photo.size > 3 * 1024 * 1024) {
                status.textContent = 'Foto gagal disimpan. Silakan ambil ulang.';
                return;
            }

            const preview = document.createElement('div');
            preview.className = 'mt-2 flex flex-col items-center gap-1';
            const url = URL.createObjectURL(photo);
            const image = document.createElement('img');
            image.src = url;
            image.alt = 'Foto kegiatan yang diambil';
            image.className = 'size-16 rounded-lg border border-indigo-200 object-cover';
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = 'Hapus foto';
            remove.className = 'text-xs font-semibold text-rose-700 underline';
            remove.addEventListener('click', () => {
                photos.delete(preview);
                preview.remove();
                URL.revokeObjectURL(url);
                status.textContent = photos.size + ' dari 3 foto diambil.';
                updateCameraControls();
            });
            preview.append(image, remove);
            previews.append(preview);
            photos.set(preview, photo);
            status.textContent = photos.size + ' dari 3 foto diambil.';
            if (photos.size === maxPhotos) closeCamera();
        } catch {
            status.textContent = 'Foto gagal diambil. Silakan coba lagi.';
        } finally {
            capturing = false;
            updateCameraControls();
        }
    });

    monevForm.addEventListener('submit', event => {
        if (capturing) {
            event.preventDefault();
            status.textContent = 'Tunggu hingga foto selesai diproses.';
        }
    });

    monevForm.addEventListener('formdata', event => {
        Array.from(photos.values()).forEach((photo, index) => {
            event.formData.append('activity_photos[]', photo, 'monev-' + (index + 1) + '.jpg');
        });
    });
}
