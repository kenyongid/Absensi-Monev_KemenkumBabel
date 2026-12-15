<script>
    (() => {
        const password = document.getElementById('admin-password');
        const confirmation = document.getElementById('admin-password_confirmation');
        const visibility = document.getElementById('show-employee-password');
        const feedback = document.getElementById('employee-password-feedback');

        function showPassword(show) {
            password.type = confirmation.type = show ? 'text' : 'password';
            visibility.setAttribute('aria-pressed', String(show));
            visibility.textContent = show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi';
        }

        visibility.addEventListener('click', () => showPassword(password.type === 'password'));
        document.getElementById('generate-employee-password').addEventListener('click', () => {
            const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnopqrstuvwxyz23456789!@#$%&*+-=?';
            const limit = 256 - (256 % alphabet.length);
            let generated = '';
            while (generated.length < 16) {
                for (const value of crypto.getRandomValues(new Uint8Array(16))) {
                    if (value < limit) generated += alphabet[value % alphabet.length];
                    if (generated.length === 16) break;
                }
            }
            password.value = confirmation.value = generated;
            showPassword(true);
            feedback.textContent = 'Kata sandi acak siap disimpan.';
        });

        document.getElementById('copy-employee-password').addEventListener('click', async () => {
            if (!password.value) {
                feedback.textContent = 'Isi atau buat kata sandi terlebih dahulu.';
                return;
            }
            try {
                await navigator.clipboard.writeText(password.value);
                feedback.textContent = 'Kata sandi disalin.';
            } catch {
                showPassword(true);
                password.focus();
                password.select();
                feedback.textContent = 'Salin kata sandi dari kolom yang dipilih.';
            }
        });

        const remove = document.getElementById('delete-employee');
        const deleteFeedback = document.getElementById('employee-delete-feedback');
        remove?.addEventListener('click', async () => {
            if (!confirm('Nonaktifkan akun ' + (remove.dataset.name || 'pegawai ini') + '? Arsip tetap tersimpan.')) return;
            remove.disabled = true;
            deleteFeedback.textContent = 'Menonaktifkan akun…';
            try {
                const response = await fetch(remove.dataset.url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        Accept: 'application/json',
                    },
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error();
                window.location.assign(remove.dataset.returnUrl);
            } catch {
                deleteFeedback.textContent = 'Akun gagal dinonaktifkan. Coba lagi.';
                remove.disabled = false;
            }
        });

        const fileInput = document.getElementById('photo');
        const imagePreview = document.getElementById('image-preview');
        const resetPhoto = document.getElementById('reset-photo');
        const savedPhoto = imagePreview.src;
        let previewUrl;
        fileInput.addEventListener('change', () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            const file = fileInput.files[0];
            previewUrl = file ? URL.createObjectURL(file) : null;
            imagePreview.src = previewUrl ?? savedPhoto;
            resetPhoto.hidden = !file;
        });

        resetPhoto.addEventListener('click', () => {
            fileInput.value = '';
            fileInput.dispatchEvent(new Event('change'));
        });

        const signatureField = document.getElementById('signature-field');
        if (signatureField) {
            const role = document.getElementById('system_role');
            const signatureInput = document.getElementById('supervisor-signature');
            function syncSignatureField() {
                const showSignature = role.value === 'supervisor';
                signatureField.hidden = !showSignature;
                signatureInput.disabled = !showSignature;
                if (!showSignature) signatureInput.value = '';
            }
            role.addEventListener('change', syncSignatureField);
            syncSignatureField();
        }
    })();
</script>
