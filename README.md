# PARAI Kemenkum Babel

PARAI (Presensi, Aktivitas, Rekap, dan Administrasi Izin) adalah aplikasi internal Kanwil Kementerian Hukum Kepulauan Bangka Belitung untuk presensi dan pemantauan aktivitas pegawai Non-ASN.

## Fitur

- Presensi masuk dan pulang dengan foto langsung dari kamera dan validasi lokasi. Akses dari HP menggunakan HTTPS agar kamera dan lokasi tersedia.
- Monev harian dengan pilihan kamera depan atau belakang dan bukti foto.
- Pengajuan izin dan cuti dengan lampiran. Cuti tahunan memiliki kuota 12 hari kerja per akun per tahun kalender. Persetujuan mengurangi saldo, sementara pengajuan yang menunggu dicadangkan dan ditampilkan terpisah.
- Dashboard per tanggal dan divisi, kalender hari libur, serta rekap gabungan kehadiran dan Monev yang bisa dicetak atau disimpan sebagai PDF.
- Masuk dengan username, verifikasi OTP email untuk Admin, dan reset kata sandi melalui email. Pengajuan baru mengirim notifikasi email kepada Admin dan Supervisor aktif.

## Hak akses

| Peran | Akses utama |
| --- | --- |
| Pegawai Non-ASN | Mengisi presensi dan Monev, mengajukan izin atau cuti, dan melihat rekapan sendiri. |
| Supervisor | Memantau pegawai, meninjau izin atau cuti, dan membuka laporan. |
| Admin | Akses peninjauan dan laporan, pengelolaan akun dan perusahaan, serta pengaturan presensi dan hari libur. |
| Tim Outsourcing | Akses baca untuk pemantauan pegawai sesuai perusahaan dan riwayat penempatannya. |

Peran akun mengatur izin akses. Divisi dipakai untuk pengelompokan pegawai, sedangkan perusahaan menentukan cakupan pemantauan Outsourcing.

## Menjalankan secara lokal

Siapkan PHP 8.2 atau lebih baru dengan ekstensi PDO MySQL dan GD, Composer, MySQL, serta Node.js 22.12 atau lebih baru. Jalankan dari root proyek. Contoh ini memakai PowerShell dan database lokal yang sudah dibuat.

1. Pada checkout baru, salin konfigurasi contoh dan instal dependensi.

   ~~~powershell
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   npm ci
   npm run build
   ~~~

2. Isi pengaturan database di .env dan setel APP_URL ke alamat aplikasi yang akan diakses. Untuk Artisan lokal, gunakan http://127.0.0.1:8000. Jalankan migrasi dan mulai server.

   ~~~powershell
   php artisan migrate
   php artisan serve
   ~~~

3. Gunakan akun pengujian yang disiapkan untuk database lokal. `php artisan db:seed` hanya menambahkan divisi referensi. Lihat panduan developer untuk data demo opsional, pemulihan database yang sudah digunakan, dan penyiapan mailer bagi OTP serta reset kata sandi.

Untuk menjalankan PARAI dengan Docker Compose, ikuti [panduan Docker](README-DEVELOPER.md#menjalankan-parai-dengan-docker). Stack lokal menyediakan PHP/Apache, MySQL, dan Mailpit untuk pengujian email.

Jika pindah dari instalasi yang sudah digunakan, ikuti [langkah pemulihan data setelah `git pull`](README-DEVELOPER.md#menyamakan-data-setelah-git-pull) untuk membawa akun, riwayat, pengaturan, dan foto dari cadangan instalasi sumber.

## Dokumentasi tim

[Panduan developer PARAI](README-DEVELOPER.md) memuat peta kode, aturan penempatan file, konfigurasi lokal, dan langkah verifikasi sebelum menggabungkan perubahan.

Makna unsur logo dan lokasi asetnya dicatat di [filosofi logo PARAI](design/parai/FILOSOFI.md).

© 2026 Fadhil Raihan · PARAI Kemenkum Babel
