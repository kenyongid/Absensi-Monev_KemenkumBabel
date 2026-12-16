# Panduan Developer PARAI

Baca [README utama](README.md) untuk prasyarat, langkah instalasi, dan hak akses aplikasi. Panduan ini membantu tim unit lain menemukan kode yang perlu diubah dan menguji dampaknya.

## Mulai dari fitur yang akan diubah

| Fitur | Titik masuk backend | Tampilan dan aset |
| --- | --- | --- |
| Login, OTP, dan reset kata sandi | [AuthController](app/Http/Controllers/AuthController.php), [PasswordResetController](app/Http/Controllers/PasswordResetController.php), [RequireEmailOtp](app/Http/Middleware/RequireEmailOtp.php) | [Form autentikasi](resources/views/auth), [layout autentikasi](resources/views/components/layouts/auth.blade.php), [CSS autentikasi](resources/css/login.css) |
| Dashboard pemantauan | [DashboardController](app/Http/Controllers/DashboardController.php) | [Halaman dashboard](resources/views/dashboard.blade.php), [partials](resources/views/dashboard), [skrip](public/js/dashboard.js) |
| Presensi harian dan Monev | [AttendanceController](app/Http/Controllers/AttendanceController.php), [WorkCalendar](app/Support/WorkCalendar.php), [SecurityShift](app/Support/SecurityShift.php) | [Presensi harian](resources/views/attendance/daily), [GPS dan presensi](public/js/attendance-daily.js), [kamera Monev](public/js/monev-camera.js) |
| Rekap dan cetak presensi–Monev | [AttendanceRecapController](app/Http/Controllers/AttendanceRecapController.php), [AttendanceRecapRequestController](app/Http/Controllers/AttendanceRecapRequestController.php) | [Rekap](resources/views/attendance/recap.blade.php), [partials rekap](resources/views/attendance/recap), [cetak](resources/views/attendance/print.blade.php) |
| Pengaturan presensi dan hari libur | [AttendanceSettingsController](app/Http/Controllers/AttendanceSettingsController.php) | [Pengaturan](resources/views/attendance/settings.blade.php), [kalender](resources/views/attendance/daily/calendar.blade.php) |
| Izin, cuti, dan peninjauan | [AdministrationController](app/Http/Controllers/AdministrationController.php), [AnnualLeaveQuota](app/Support/AnnualLeaveQuota.php), [LeaveSubmitted](app/Notifications/LeaveSubmitted.php) | [Form, daftar, dan cetak](resources/views/administration), [dialog peninjauan](public/js/administration.js) |
| Tanda tangan Supervisor | [AdminController](app/Http/Controllers/AdminController.php), [SupervisorApproval](app/Support/SupervisorApproval.php), [SupervisorSignatureController](app/Http/Controllers/SupervisorSignatureController.php) | [Unggahan pada edit pegawai](resources/views/admin/edit/signature-field.blade.php), [QR tanda tangan](resources/views/components/layouts/signature-qr.blade.php) |
| Lonceng antrean persetujuan | [ReviewNotificationController](app/Http/Controllers/ReviewNotificationController.php), rute `notifications.reviews` | [Navbar](resources/views/components/layouts/navbar.blade.php), [pembaruan jumlah](resources/js/layout.js) |
| Akun, profil, dan penempatan | [AdminController](app/Http/Controllers/AdminController.php), [UserController](app/Http/Controllers/UserController.php), [OutsourcingHistory](app/Support/OutsourcingHistory.php) | [Data pegawai](resources/views/admin), [profil](resources/views/users/show.blade.php) |
| Akses foto dan lampiran | [PhotoPreviewController](app/Http/Controllers/PhotoPreviewController.php), [konfigurasi penyimpanan](config/filesystems.php) | Gunakan rute bernama photo.preview dari Blade atau URL yang diberikan server. |

Untuk menelusuri sebuah tombol, mulai dari rute bernama di Blade. Cari nama tersebut di [routes/web.php](routes/web.php), ikuti controller yang ditautkan, lalu periksa middleware dan query yang menentukan cakupan data. Jalankan **php artisan route:list -v** untuk melihat rute dan middleware terdaftar.

## Aturan penempatan dan perubahan file

### Membaca penanda AWAL dan AKHIR

- Pada Blade, cari `{{-- AWAL Form absen masuk --}}` atau nama blok terkait. Pasangan `AKHIR` berada setelah tag penutup blok. Komentar Blade hanya untuk developer dan tidak keluar di HTML.
- Pada controller, gunakan `// AWAL` dan `// AKHIR` untuk kelompok metode yang mengerjakan satu alur. Letakkan aturan penting di awal kelompok, misalnya cakupan peran, zona waktu, atau batas transaksi. Buka juga `routes/web.php` untuk memastikan rute dan middleware yang memanggilnya.
- Di `routes/web.php`, tambahkan rute ke blok fitur terkait. Dalam grup presensi, `prefix('attendance')` menambahkan `/attendance` pada URL dan `name('attendance.')` menambahkan awalan nama rute. Tempatkan rute statis sebelum rute parameter yang bisa menangkap URL yang sama. Periksa hasilnya dengan `php artisan route:list -v --path=attendance`.
- Saat menambah blok besar, beri pasangan komentar dengan nama yang sama dan letakkan keduanya pada tingkat indentasi yang sama. Gunakan komentar untuk menunjukkan batas fitur atau alasan aturan bisnis. Hindari komentar yang hanya mengulang isi kode.

Contoh alur presensi dimulai di `attendance/index.blade.php`, masuk ke `attendance/daily/check-in.blade.php` atau `check-out.blade.php`, lalu diproses oleh `AttendanceController::checkIn` atau `checkOut`. Rekap dimulai di `attendance/recap.blade.php`. Form filternya dan tabel berada di folder `attendance/recap`, sedangkan data ditangani `AttendanceRecapController`.

- **Rute dan controller** — Definisikan URL, metode HTTP, nama rute, dan middleware di routes/web.php. Tempatkan validasi serta penyusunan respons di controller fitur terkait. Saat memindahkan metode, pertahankan nama rute, metode HTTP, parameter, serta bentuk respons yang dipakai Blade dan JavaScript.
- **Model, aturan bersama, dan migrasi** — Simpan relasi dan scope di app/Models. Tempatkan aturan yang dipakai lintas fitur seperti kalender, shift, dan cakupan perusahaan di app/Support. Tambahkan migrasi baru saat skema berubah. Riwayat migrasi lama membantu keduanya, instalasi baru dan pembaruan instalasi lama.
- **Blade dan CSS** — Simpan halaman di resources/views/<fitur>. Gunakan partial saat suatu subbagian punya tanggung jawab yang jelas. Gunakan resources/views/components/layouts untuk komponen lintas fitur. Tempatkan CSS kerangka di layout.css, komponen umum di components.css, dan form autentikasi di login.css.
- **JavaScript** — resources/js/app.js adalah entry point Vite, layout.js menangani interaksi bersama, dan public/js memuat skrip yang dipanggil halaman tertentu. Untuk skrip per halaman, periksa tag script di Blade, pertahankan urutan defer bila ada dependensi, dan gunakan data-* untuk mengirim konfigurasi dari server.
- **Aset dan konfigurasi** — Ubah sumber di resources, lalu bangun ulang artefak public/build. Perbarui .env.example saat menambah variabel konfigurasi. Simpan kredensial, token, dan data pegawai di lingkungan masing-masing.
- **Sebelum menghapus file** — Cari nama kelas, nama rute, alias, nama view, dan path aset. Periksa registrasi provider, middleware, entry point Vite, pemanggilan Blade dinamis, seeder, atau job lama. Kode Task/Project lama telah dibersihkan. Migrasi historis dan tabelnya dipertahankan.

## Aturan bisnis dan akses yang perlu dijaga

- Perubahan peran, perusahaan, email, atau kata sandi lewat pengelolaan SDM mengganti versi akses dan mencabut token lama. Jangan memindahkan pembaruan tersebut ke luar transaksi akun.
- Admin dan Supervisor dapat menandai catatan di rekap untuk tinjauan manual. Foto dan lokasi dari perangkat adalah bukti pendukung. Tinjauan tidak mengubah status kehadiran.
- QR penerbitan pada laporan harian dan rekap pemantauan menyertakan sidik SHA-256 dari HTML cetak. Sidik tercantum di halaman verifikasi dan metadata HTML. Tautan verifikasi dokumen yang sudah terbit tetap berlaku.
- Admin mengunggah tanda tangan dari **Pegawai → Edit pegawai → Simpan perubahan**. `AdminController::update` menyimpan perubahan akun dan gambar dalam satu alur. Persetujuan menyimpan akun pelaksana, identitas Supervisor, serta versi gambar pada disk privat `employee-files`.
- QR surat izin/cuti dan rekap resmi membuka PNG tanda tangan tanpa login melalui `administration.signature` dan `attendance.recap-requests.signature`. Rute memvalidasi tautan bertanda tangan sebelum membaca gambar. Akses surat dan isi rekap tetap mengikuti hak akun. QR rekap terikat pada keputusan yang tercetak dan berhenti berlaku saat periode itu diajukan ulang.
- Surat izin/cuti dan laporan cetak memakai `components/layouts/document-letterhead.blade.php` untuk kop Kanwil dan `resources/css/report-print.css` untuk tipografi dan margin A4.
- Pegawai mengajukan cetak pada periode bulanan di menu **Rekap**. Supervisor dan Admin membuka **Tinjau permintaan rekap** untuk melihat isi dan memberi keputusan. Supervisor memakai akun sendiri, sedangkan Admin memilih Supervisor aktif. Perubahan isi setelah disetujui memerlukan pengajuan ulang.

- Pegawai memproses data sendiri. Admin dan Supervisor mendapat aksi peninjauan. Outsourcing memiliki akses baca dan cakupan historis berdasarkan perusahaan. Terapkan pembatasan pada query atau controller, termasuk permintaan langsung ke URL, file, dan laporan.
- `AnnualLeaveQuota` memakai kalender kerja Asia/Jakarta dan satu kuota 12 hari per tahun untuk Cuti Tahunan serta Izin Sakit. Persetujuan kedua kategori, termasuk riwayat lama, mengurangi saldo. Pengajuan yang menunggu mencadangkan hari hingga diputuskan. Penolakan melepas cadangan, dan penghapusan persetujuan mengembalikan saldo. Form dan server memeriksa kuota sesuai tahun periode yang dipilih.
- `AdministrationController::approve` menyimpan `approved_work_dates` untuk pembagian kuota lintas tahun dan pemulihan presensi. Arsip satu tahun memakai durasi persetujuan yang tersimpan. Arsip lintas tahun tanpa daftar tanggal memakai kalender dan divisi saat ini. Pertahankan transaksi dan kunci baris pengguna pada setiap perubahan izin/cuti.
- Foto dan lampiran disimpan di disk employee-files dengan root storage/app/employee-files. Rute photo.preview menangani otorisasi akses. Direktori tersebut harus tetap berada di luar direktori web public.
- Admin wajib OTP email. Supervisor juga wajib jika AUTH_STAFF_EMAIL_VERIFICATION aktif. Saat mengubah login, uji kredensial salah, akun nonaktif, OTP salah atau kedaluwarsa, dan pengalihan sesuai peran.
- Atur APP_URL ke origin publik ber-HTTPS pada produksi agar tautan reset mengarah ke domain yang benar. Atur APP_DEBUG=false dan SESSION_SECURE_COOKIE=true untuk produksi HTTPS. ADMIN_SUPPORT_WHATSAPP adalah nomor dukungan publik berkode negara yang ditampilkan pada footer.

## Panduan pengaturan jam presensi

Admin membuka **Absensi → Pengaturan absensi → Jadwal presensi reguler**. Semua jam memakai WIB dan diisi berurutan dalam hari kerja yang sama.

| Field database | Label di form | Aturan |
| --- | --- | --- |
| `check_in_start` | Jam buka absen masuk | Absen masuk dibuka pukul 06.30 WIB pada hari kerja reguler. |
| `check_in_end` | Batas masuk tepat waktu | Batas awalnya 07.30 WIB. Absen setelah batas tercatat terlambat sampai form masuk ditutup pada jam pulang. |
| `check_out_start` | Jam pulang Senin–Kamis | Absen pulang Senin–Kamis dibuka pukul 16.30 WIB. Jadwal Jumat menggunakan batas tetap 10.30 WIB. |

- `AttendanceSettingsController::updateSettings` menormalkan masukan ke `HH:mm:ss` dan memastikan jam buka masuk ≤ batas tepat waktu ≤ jam buka pulang. Simpan nama field di atas untuk kompatibilitas dengan database lama.
- `AttendanceController::checkIn` dan `checkOut` memakai data `OfficeSetting` untuk presensi reguler. Satpam mengikuti jadwal di `app/Support/SecurityShift.php`, termasuk shift malam yang berakhir esok hari.
- Monev reguler ditutup pukul 16.00 WIB pada Senin–Kamis dan 10.00 WIB pada Jumat. Jumat adalah hari masuk kantor dan tetap memakai radius GPS kantor. Absen pulang masih mensyaratkan minimal lima kegiatan. Ketentuan waktu dipakai dari `WorkCalendar` dan `AttendanceController`.
- Satpam memilih Shift 1 pukul 06.30–18.30 atau Shift 2 pukul 18.30–06.30 WIB. Absen pulang Shift 2 lewat tengah malam tercatat pada tanggal mulai shift. Kode lama dibaca dengan jam asalnya melalui `SecurityShift`.
- Jika mengubah jadwal, uji satu detik sebelum dan tepat pada jam buka masuk/pulang, tepat dan sesudah batas tepat waktu, input yang terbalik, serta shift malam Satpam.

## Migration, seeder, dan pemindahan data

| Kebutuhan | Langkah |
| --- | --- |
| Instalasi kosong | Jalankan `php artisan migrate`. Migration menyiapkan skema, kalender awal, dan pengaturan kantor awal. Jalankan `php artisan db:seed` bila perlu melengkapi divisi referensi. Siapkan Admin aktif melalui prosedur unit TIK dengan email penerima OTP. |
| Memindahkan PARAI yang sudah digunakan | Pulihkan dump database asli beserta tabel `migrations` dan salin direktori berkas privat. Periksa `php artisan migrate:status`, lalu jalankan migration yang masih tertunda. Akun, riwayat presensi dan Monev, pengajuan, agenda, serta lokasi yang dikalibrasi berasal dari backup tersebut. |
| Mencoba dengan data contoh | Pada database pengembangan terpisah, jalankan `php artisan db:seed --class=NonAsnDummySeeder`. Jika perlu akun Admin contoh, jalankan `php artisan db:seed --class=UserSeeder` secara terpisah. |

Seeder utama hanya menambahkan divisi referensi yang belum ada. Simpan data operasional seperti alamat email, NIK, koordinat yang dikalibrasi, dan riwayat pegawai di database. Uji pembaruan di salinan database sebelum menerapkannya ke server produksi. Pada instalasi dengan data aktif, jangan menjalankan `migrate:fresh` karena perintah tersebut menghapus tabel.

### Menyamakan data setelah `git pull`

1. Ambil cadangan terenkripsi dari pengelola instalasi sumber. Simpan arsip dan kata sandinya terpisah. Hindari memasukkan dump, kunci aplikasi, dan dokumen pegawai ke Git.
2. Ekstrak arsip di luar direktori web. Impor `database.sql` ke database MySQL baru yang kosong, lalu arahkan konfigurasi `DB_*` di `.env` ke database tersebut. Biarkan database lama tersedia sampai hasil pemulihan diperiksa.
3. Salin isi `employee-files/` dari arsip ke `storage/app/employee-files/`. Untuk pemindahan instalasi yang sama, gunakan nilai `APP_KEY` dari berkas `app-key.txt` jika disertakan agar tautan verifikasi laporan lama tetap berlaku. Atur `APP_URL` dan SMTP untuk lingkungan tujuan.
4. Jalankan `php artisan config:clear` dan `php artisan migrate:status`. Terapkan migrasi yang masih tertunda. Masuk menggunakan akun yang sudah ada, periksa ringkasan dan kalender, lalu buka satu foto presensi serta satu lampiran izin melalui aplikasi.

## Email dan akses untuk pengujian lokal

Login dengan kata sandi demo diblokir secara default. Gunakan **php artisan security:reset-password EMAIL_AKUN** di terminal privat untuk menetapkan kata sandi lokal dan **php artisan security:demo-passwords** untuk mengaudit kata sandi demo.

Untuk alur email lokal, gunakan Mailpit atau mailer uji. Dengan Mailpit, sesuaikan MAIL_HOST dan MAIL_PORT sesuai alamat yang bisa dicapai proses PHP, lalu buka inbox Mailpit untuk OTP dan tautan reset. Untuk produksi, masukkan pengaturan SMTP dan pengirim resmi di .env. Jalankan **php artisan config:clear** setelah mengubah konfigurasi pada lingkungan pengembangan yang sebelumnya memakai cache konfigurasi.

## Verifikasi sebelum digabungkan

Aktifkan ekstensi PHP `pdo_sqlite` untuk tes jadwal dan kuota cuti. Tes tersebut memakai database SQLite sementara di memori.

~~~powershell
php artisan test
php artisan route:list -v
php artisan view:cache
php artisan view:clear
npm run build
git diff --check
~~~

Untuk perubahan presensi atau Monev, cek lokasi, kamera depan dan belakang, dan satu alur kirim dari HP melalui HTTPS. Untuk rekap, cek persetujuan cetak, akses dokumen lintas akun, dan QR gambar tanpa login. Untuk cuti, cek hari kerja ke-12 dan ke-13, pembagian lintas tahun, serta perubahan saldo setelah persetujuan, penolakan, dan penghapusan. Gunakan akun pengujian dan mailer uji saat mencoba notifikasi.

Dalam catatan perubahan, tulis fitur yang diubah, migrasi atau konfigurasi yang diperlukan, serta hasil uji yang betul-betul dijalankan.

## Penyiapan hosting

Pada instalasi lama, sesuaikan `APP_NAME="PARAI Kemenkum Babel"` di `.env` agar judul halaman dan nama pengirim email mengikuti identitas baru.

Untuk upload foto profil hingga 5 MB, setel `upload_max_filesize=5M` dan `post_max_size=8M` atau lebih pada PHP yang melayani website. Muat ulang layanan PHP setelah mengubah konfigurasi.

1. Arahkan document root domain ke direktori `public/`. Siapkan HTTPS dan pastikan PHP dapat menulis ke `storage/` serta `bootstrap/cache/`. Jika HTTPS berhenti di reverse proxy terpisah, konfigurasikan alamat proxy tepercaya sesuai topologi hosting. Verifikasi redirect dan URL yang dihasilkan memakai HTTPS.
2. Setel `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke origin HTTPS sebenarnya, dan `SESSION_SECURE_COOKIE=true` di lingkungan server. Gunakan kredensial database dan SMTP produksi. Pertahankan `APP_KEY` dari instalasi yang dipindahkan melalui penyimpanan rahasia. Buat kunci baru hanya untuk instalasi baru.
3. Cadangkan database serta `storage/app/employee-files` bersama-sama. Untuk instalasi lama yang masih menyimpan lampiran di `storage/app/public`, sertakan direktori itu di cadangan dan pemindahan agar migrasi penyimpanan privat dapat memprosesnya. Uji pemulihan salinan di staging sebelum menjalankan migrasi produksi.
4. Instal dependensi PHP produksi dengan `composer install --no-dev --optimize-autoloader`. Bangun aset dengan `npm ci` dan `npm run build` di lingkungan build, lalu sertakan `public/build` dalam hasil deploy. Setelah cadangan dan konfigurasi tersedia, jalankan `php artisan config:clear`, `php artisan migrate --force`, dan `php artisan config:cache`.
5. Uji dari HP melalui HTTPS. Masuk sebagai pegawai, ambil foto dengan kamera dan lokasi, kirim Monev, absen pulang, dan buka satu foto lama dengan akun yang berwenang. Uji juga OTP Admin, reset kata sandi lewat email sungguhan, serta pengajuan izin dengan lampiran. Cetak ulang surat dan rekap setelah mengganti domain karena QR menyimpan alamat saat dokumen dicetak. Pindai QR tanda tangan yang baru dari jendela privat untuk memastikan gambar terbuka tanpa login. Uji akses dokumen lengkap secara terpisah menggunakan akun yang berwenang.
6. Catat durasi dari klik Masuk hingga form OTP muncul dan waktu email tiba. Bandingkan juga durasi pengajuan cuti dengan dan tanpa pengiriman notifikasi pada staging. Pertimbangkan antrean untuk notifikasi pengajuan setelah ada data perlambatan dan layanan worker siap. OTP tetap dikirim ketika login.

## Menjalankan PARAI dengan Docker

Gunakan Docker dengan plugin Compose. Di Windows, jalankan dari PowerShell jika Docker Desktop sudah aktif, atau dari shell Ubuntu jika Docker Engine dipasang di WSL 2. Untuk VPS Linux, pasang Docker Engine dan plugin Compose. [Panduan Windows](https://docs.docker.com/desktop/setup/install/windows-install/) · [Panduan Docker Engine Ubuntu](https://docs.docker.com/engine/install/ubuntu/)

### Konfigurasi lokal

Salin `.env.docker.example` ke `.env.docker`. Isi `APP_KEY` dengan kunci Laravel dan gunakan kata sandi acak yang berbeda untuk `DB_PASSWORD` serta `MYSQL_ROOT_PASSWORD`. Untuk instalasi kosong, jalankan `php artisan key:generate --show` atau buat 32 byte acak dalam format `base64:...`. Saat memulihkan instalasi lama, gunakan `APP_KEY` dari instalasi asal agar tautan bertanda tangan tetap dapat diverifikasi pada alamat yang digunakan saat penerbitan. File `.env.docker` disimpan di luar Git dan build image.

Jalankan dari direktori proyek. Untuk data lama, pulihkan database sebelum menjalankan migrasi di bawah.

~~~text
docker compose --env-file .env.docker --profile local up -d --build --wait
docker compose --env-file .env.docker exec -u www-data app php artisan migrate --force
docker compose --env-file .env.docker exec -u www-data app php artisan db:seed --force
~~~

PARAI tersedia di `http://localhost:8080`. Inbox Mailpit untuk OTP dan reset kata sandi tersedia di `http://localhost:8025`. Untuk database uji kosong, jalankan seeder `UserSeeder` secara eksplisit, lalu langsung set kata sandi privat untuk akun `admin@example.com` dengan `php artisan security:reset-password admin@example.com` di service `app`. Gunakan username `admin` dan ambil OTP dari Mailpit. [Panduan Mailpit](https://mailpit.axllent.org/docs/install/docker/)

### Memindahkan instalasi Laragon yang sudah digunakan

1. Ekspor database Laragon sebagai SQL, termasuk tabel `migrations`, dan siapkan salinan `storage/app/employee-files`. Gunakan dump yang dapat diimpor ke nama database yang disetel di `.env.docker`. Simpan dump dan berkas pegawai di penyimpanan privat.
2. Jalankan `docker compose --env-file .env.docker up -d --wait db` untuk menyiapkan target yang kosong. Salin dump dengan `docker compose --env-file .env.docker cp backup.sql db:/tmp/parai-restore.sql`, lalu impor dengan perintah berikut.

   ~~~text
   docker compose --env-file .env.docker exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u "$MYSQL_USER" "$MYSQL_DATABASE" < /tmp/parai-restore.sql'
   ~~~

3. Setelah impor berhasil, mulai stack lokal untuk membuat volume aplikasi. Dari root checkout yang memiliki salinan berkas Laragon, jalankan perintah berikut. Jika salinan berasal dari direktori backup lain, gunakan path salinan tersebut untuk argumen pertama `cp`.

   ~~~text
   docker compose --env-file .env.docker --profile local up -d --build --wait
   docker compose --env-file .env.docker cp storage/app/employee-files/. app:/var/www/html/storage/app/employee-files/
   docker compose --env-file .env.docker exec -u root app chown -R www-data:www-data storage/app/employee-files
   docker compose --env-file .env.docker exec -u www-data app php artisan migrate --force
   ~~~

4. Periksa akun, histori presensi, satu lampiran izin dan satu QR tanda tangan sebelum mengalihkan pengguna ke instalasi Docker. Cetak ulang dokumen yang QR-nya masih menyimpan alamat lama.

### Operasional dan hosting

- `Dockerfile` membangun aset Vite dan dependensi Composer. Apache menyajikan `public/`. `compose.yaml` memasang volume `mysql_data` untuk database dan `app_storage` untuk foto, lampiran, serta tanda tangan. `docker compose down` mempertahankan kedua volume. Cadangkan database dan penyimpanan privat bersama sebelum pembaruan besar. [Dokumentasi volume Docker](https://docs.docker.com/reference/compose-file/volumes/)
- Pada VPS, jalankan Compose tanpa profil `local` dan arahkan reverse proxy HTTPS ke `127.0.0.1:8080`. Isi domain HTTPS di `APP_URL`, set `APP_ENV=production`, `SESSION_SECURE_COOKIE=true`, dan isi SMTP sungguhan. Konfigurasikan proxy tepercaya dan uji OTP, reset kata sandi, kamera, serta QR dari HP. [Panduan Compose produksi](https://docs.docker.com/compose/how-tos/production/)
- Untuk pembaruan, buat cadangan, bangun ulang aplikasi dengan `up -d --build --wait`, dan jalankan `php artisan migrate --force` dalam service `app`. Gunakan `docker compose --env-file .env.docker ps` dan `docker compose --env-file .env.docker logs app db` untuk memeriksa status.

## Deploy Docker di server kantor dengan subdomain publik

Panduan ini memakai VM Ubuntu 24.04 LTS dan contoh subdomain `parai.example.org`. Ganti subdomain, IP, dan detail SMTP dengan data yang disediakan tim TI. Pengguna membuka subdomain lewat HTTPS dari jaringan seluler atau Wi-Fi. MySQL tetap di jaringan internal Docker dan SSH menggunakan jalur administrasi kantor.

### 1. Siapkan jalur publik dan DNS kantor

| Infrastruktur kantor | DNS publik | Jalur ke PARAI |
| --- | --- | --- |
| Kantor sudah memiliki reverse proxy atau WAF publik | Arahkan `parai` ke IPv4 publik gateway dengan record `A`, atau gunakan `CNAME` ke hostname gateway sesuai konfigurasi tim TI. | Gateway menangani HTTPS. Arahkan upstream ke alamat privat VM pada port backend dan izinkan akses backend hanya dari gateway melalui ACL jaringan. |
| Kantor memakai firewall atau router dengan IPv4 publik dan VM khusus PARAI | Buat record `A` `parai` menuju IPv4 publik router. | Tim TI meneruskan TCP `80` dan `443` ke VM untuk Caddy. Apache aplikasi tetap terikat ke `127.0.0.1:8080` pada VM. |

Tetapkan IP privat VM yang tetap. Tambahkan record `AAAA` hanya jika jalur IPv6 publik sudah siap. Jika kantor berada di balik CGNAT dan belum memiliki gateway publik yang bisa meneruskan trafik, tim TI perlu menyediakan jalur publik yang dapat menerima koneksi masuk, misalnya IPv4 publik dari ISP. DNS saja tidak membuat server privat dapat dijangkau dari internet. [RFC tentang ruang alamat CGNAT](https://www.rfc-editor.org/info/rfc6598/) · [Persyaratan HTTPS Caddy](https://caddyserver.com/docs/automatic-https)

### 2. Pasang Docker dan siapkan konfigurasi produksi

Di VM Ubuntu, ikuti bagian **Install using the apt repository** pada [panduan Docker Engine untuk Ubuntu](https://docs.docker.com/engine/install/ubuntu/). Pasang Engine dan plugin Compose dari repositori itu. Pastikan VM diizinkan mengambil image serta dependensi build, atau siapkan image melalui sistem build kantor. Periksa instalasi dengan perintah berikut.

~~~bash
sudo systemctl enable --now docker
sudo docker version
sudo docker compose version
~~~

Salin checkout lengkap ke VM, termasuk `Dockerfile`, `compose.yaml`, `.dockerignore`, `.env.docker.example`, dan `docker/`. Git hanya membawa file yang sudah masuk commit. Salin konfigurasi contoh saat penyiapan pertama dan batasi akses file rahasia.

~~~bash
umask 077
if [ ! -e .env.docker ]; then
    cp .env.docker.example .env.docker
fi
chmod 600 .env.docker
nano .env.docker
~~~

Setel nilai ini di `.env.docker`.

~~~dotenv
APP_ENV=production
APP_URL=https://parai.example.org
SESSION_SECURE_COOKIE=true
PARAI_PORT=8080
~~~

Pertahankan `APP_KEY` dari instalasi yang datanya dipindahkan. Isi `DB_PASSWORD` dan `MYSQL_ROOT_PASSWORD` dengan kata sandi baru yang berbeda. Isi `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_REQUIRE_TLS`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS` sesuai pengirim resmi. Pastikan VM dapat menjangkau SMTP agar OTP, tautan reset, dan notifikasi pengajuan terkirim. `compose.yaml` sudah menetapkan `APP_DEBUG=false`. Jalankan produksi tanpa profil `local` agar Mailpit tidak berjalan.

### 3. Pindahkan data sebelum mengalihkan pengguna

Ambil data dari sistem yang benar-benar dipakai pegawai. Jeda pengisian presensi, Monev, dan pengajuan baru saat mengambil salinan final. Untuk Laragon, ekspor SQL beserta tabel `migrations` sebagai `parai.sql` dan arsipkan folder `storage/app` dengan path `app` di dalam `storage-app.tar.gz`. Dari Bash di folder proyek Laragon, arsipnya bisa dibuat dengan `tar -C storage -czf ~/parai-migrasi/storage-app.tar.gz app` setelah folder tujuan dibuat dan dilindungi. Untuk Docker Desktop, gunakan terminal Bash yang terhubung ke Docker Desktop dan jalankan dari folder proyek.

~~~bash
umask 077
mkdir -p ~/parai-migrasi
docker compose --env-file .env.docker exec -T db sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF -u "$MYSQL_USER" "$MYSQL_DATABASE"' \
  > ~/parai-migrasi/parai.sql
docker compose --env-file .env.docker exec -T app \
  tar -C /var/www/html/storage -czf - app \
  > ~/parai-migrasi/storage-app.tar.gz
test -s ~/parai-migrasi/parai.sql
tar -tzf ~/parai-migrasi/storage-app.tar.gz
~~~

Setelah kedua backup berhasil, pindahkan melalui SFTP atau SCP ke `~/parai-migrasi` pada VM. Simpan folder tersebut dengan izin `700` dan file backup dengan izin `600`. Jalankan pemulihan dari folder proyek di VM. Impor SQL berikut hanya untuk database target yang baru dan kosong.

~~~bash
parai() { sudo docker compose --env-file .env.docker "$@"; }

parai config --quiet
parai up -d --wait db
parai exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u "$MYSQL_USER" "$MYSQL_DATABASE"' \
  < ~/parai-migrasi/parai.sql
~~~

Setelah impor berhasil, buat volume aplikasi dengan menjalankan service `app`, pulihkan berkas, lalu jalankan migrasi yang tertunda. [Dokumentasi `mysqldump`](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html)

~~~bash
parai up -d --build app
parai exec -T -u root app tar -xzf - -C /var/www/html/storage \
  < ~/parai-migrasi/storage-app.tar.gz
parai exec -u root app chown -R www-data:www-data storage/app
parai exec -u www-data app php artisan migrate --force
parai ps
curl -fsS -o /dev/null http://127.0.0.1:8080/login
~~~

Lanjutkan setelah tiap langkah berhasil. Untuk penggunaan rutin, cadangkan database dan `storage/app` secara terjadwal ke penyimpanan terpisah yang dikelola kantor, lalu uji pemulihannya. Hindari `docker compose down -v` pada instalasi aktif karena opsi `-v` menghapus volume data.

### 4. Pasang HTTPS sesuai jalur jaringan

**Jika Caddy berjalan di VM PARAI**, pasang paket stabil dari [panduan instalasi Caddy untuk Ubuntu](https://caddyserver.com/docs/install). Tambahkan blok ini di `/etc/caddy/Caddyfile`.

~~~caddyfile
parai.example.org {
    reverse_proxy 127.0.0.1:8080
}
~~~

~~~bash
sudo caddy validate --config /etc/caddy/Caddyfile
sudo systemctl reload caddy
sudo systemctl status caddy --no-pager
~~~

Saat DNS publik dan jalur TCP `80` serta `443` sudah aktif, Caddy mengurus penerbitan, pembaruan sertifikat, dan pengalihan HTTP ke HTTPS. [Panduan HTTPS otomatis](https://caddyserver.com/docs/automatic-https)

**Jika HTTPS ditangani gateway kantor pada mesin terpisah**, gunakan sertifikat di gateway. Terapkan ACL jaringan lebih dulu agar hanya gateway yang bisa menjangkau port backend `8080`. Ganti alamat bind pada pemetaan port `app` di `compose.yaml` dari `127.0.0.1` ke IP privat VM, lalu jalankan `parai up -d --wait app` untuk menerapkan pemetaan. Arahkan upstream dari gateway ke IP privat tersebut pada port `8080` dan cek koneksi dari sisi gateway. Docker mempunyai aturan penerusan port sendiri, sehingga ACL jaringan perlu diperiksa bersama konfigurasi firewall VM. Gateway harus meneruskan `Host` asli beserta skema HTTPS dan IP klien yang telah diproses oleh proxy tepercaya. [Port publishing Docker](https://docs.docker.com/engine/network/port-publishing/) · [Docker dan firewall](https://docs.docker.com/engine/network/packet-filtering-firewalls/)

Pada kedua jalur, akses `https://parai.example.org/login` lewat proxy dan lihat alamat sumber yang dicatat Apache dengan `parai logs --tail=40 app`. Untuk Caddy di VM yang sama, Docker bisa membuat Apache melihat IP gateway jaringan Docker. Jika alamat itu belum dipercaya, tambahkan hanya alamat proxy atau gateway yang terverifikasi ke `$proxies` di [`TrustProxies.php`](app/Http/Middleware/TrustProxies.php), lalu jalankan `parai up -d --build --wait app`. Periksa lagi saat jaringan Docker dibuat ulang. Laravel memakai informasi proxy ini untuk mengenali HTTPS dan IP pengunjung. [Dokumentasi proxy tepercaya Laravel](https://laravel.com/docs/12.x/requests#configuring-trusted-proxies)

### 5. Uji dari HP dan dokumen yang baru dicetak

1. Cek DNS publik, misalnya dengan `nslookup parai.example.org 1.1.1.1`. Matikan Wi-Fi dan VPN di HP, lalu buka `https://parai.example.org` dengan data seluler. Pastikan sertifikat diterima browser dan alamat tetap pada subdomain tersebut setelah login. Jika alamat hanya gagal dari Wi-Fi kantor, minta tim TI memeriksa DNS internal atau dukungan NAT loopback.
2. Dengan akun uji, cek kamera depan dan belakang, izin lokasi, kirim presensi atau Monev, dan buka satu foto lama. Uji OTP Admin serta tautan reset. Tautan email harus mengarah ke subdomain publik baru. [Fitur browser yang memerlukan HTTPS](https://developer.mozilla.org/en-US/docs/Web/Security/Defenses/Secure_Contexts/features_restricted_to_secure_contexts)
3. Cetak satu bukti izin/cuti yang disetujui dan satu rekap resmi yang disetujui dengan tanda tangan Supervisor. Pindai masing-masing QR dari browser privat di HP melalui data seluler. Hasil yang diharapkan adalah gambar tanda tangan PNG tanpa login. Uji akses dokumen lengkap secara terpisah untuk memastikan akun yang berwenang tetap diperlukan.
4. Cetak ulang dokumen yang QR-nya masih memuat alamat ngrok atau domain lama. Jika QR baru gagal, cek URL hasil pindai, persetujuan dan versi rekap, ketersediaan berkas tanda tangan di `storage/app/employee-files`, serta kesamaan `APP_KEY` dengan instalasi asal. Proxy atau WAF harus meneruskan query string QR agar Laravel dapat memvalidasi tautan.
5. Setelah data lama, email, dan kedua jenis QR lolos uji, bagikan subdomain baru. Pertahankan cadangan instalasi lama sampai pemulihan data dan penerimaan pengguna selesai.
