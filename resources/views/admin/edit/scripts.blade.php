<script>
    function togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.add('text-blue-600');
        } else {
            input.type = 'password';
            icon.classList.remove('text-blue-600');
        }
    }

    function setDefaultPassword(pass) {
        document.getElementById('admin_password').value = pass;
        document.getElementById('admin_password_confirmation').value = pass;
        document.getElementById('admin_password').type = 'text';
        document.getElementById('admin_password_confirmation').type = 'text';
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'info',
                title: 'Password Standar Ditetapkan',
                text: `Password baru diset: "${pass}". Klik Simpan Perubahan untuk mengaktifkan.`,
                timer: 2500,
                showConfirmButton: false
            });
        }
    }

    function generateRandomPassword() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%';
        let randomPass = '';
        for (let i = 0; i < 10; i++) {
            randomPass += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('admin_password').value = randomPass;
        document.getElementById('admin_password_confirmation').value = randomPass;
        document.getElementById('admin_password').type = 'text';
        document.getElementById('admin_password_confirmation').type = 'text';

        navigator.clipboard.writeText(randomPass).then(() => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Password Acak Dibuat & Disalin!',
                    text: `Password baru: "${randomPass}" (Telah otomatis disalin ke clipboard).`,
                    timer: 3500
                });
            }
        });
    }

    function copyCurrentPassword() {
        const val = document.getElementById('admin_password').value;
        if (!val) {
            alert('Silakan ketik atau generate password terlebih dahulu.');
            return;
        }
        navigator.clipboard.writeText(val).then(() => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Disalin!',
                    text: `Password "${val}" berhasil disalin ke clipboard.`,
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                alert('Password disalin ke clipboard.');
            }
        });
    }

    function confirmDeleteFromEdit(employeeId, name) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Hapus Pegawai Ini?',
                html: `Apakah Anda yakin ingin menghapus akun pegawai <b>${name}</b>?<br><span style="color:#dc2626; font-size:12px;">Data presensi dan akun login akan dihapus permanen.</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus Sekarang!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/admin/${employeeId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Terhapus!', 'Data pegawai berhasil dihapus.', 'success').then(() => {
                                window.location.href = "{{ route('admin.index') }}";
                            });
                        } else {
                            Swal.fire('Error', data.message || 'Gagal menghapus.', 'error');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        Swal.fire('Error', 'Terjadi kesalahan sistem saat menghapus.', 'error');
                    });
                }
            });
        } else {
            if (confirm(`Hapus akun pegawai ${name}?`)) {
                // fallback
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/admin/${employeeId}`;
                form.innerHTML = `
                    <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').getAttribute('content')}">
                    <input type="hidden" name="_method" value="DELETE">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    }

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
</script>
