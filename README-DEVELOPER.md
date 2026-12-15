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
- `AnnualLeaveQuota` memakai kalender kerja Asia/Jakarta dan kuota 12 hari per tahun. Cuti tahunan yang disetujui mengurangi saldo. Hari pada pengajuan pending dicadangkan untuk validasi pengajuan lain dan ditampilkan terpisah. Penolakan melepas cadangan, dan penghapusan persetujuan mengembalikan saldo.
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
5. Uji dari HP melalui HTTPS. Masuk sebagai pegawai, ambil foto dengan kamera dan lokasi, kirim Monev, absen pulang, dan buka satu foto lama dengan akun yang berwenang. Uji juga OTP Admin, reset kata sandi lewat email sungguhan, serta pengajuan izin dengan lampiran. Cetak ulang surat setelah mengganti domain karena QR menyimpan alamat lengkap dari `APP_URL`. Pindai QR baru dan masuk dengan akun yang berhak melihat surat.
6. Catat durasi dari klik Masuk hingga form OTP muncul dan waktu email tiba. Bandingkan juga durasi pengajuan cuti dengan dan tanpa pengiriman notifikasi pada staging. Pertimbangkan antrean untuk notifikasi pengajuan setelah ada data perlambatan dan layanan worker siap. OTP tetap dikirim ketika login.

### Opsi Docker pada VPS

Gunakan Docker Compose jika tim mengelola VPS atau server Linux. Siapkan `Dockerfile` yang membangun aset Vite dan dependensi Composer, lalu menjalankan aplikasi PHP dengan ekstensi PDO MySQL dan GD. Definisikan aplikasi, reverse proxy HTTPS, dan MySQL di Compose. Gunakan MySQL terkelola jika tim ingin menyerahkan pengelolaan database ke penyedia hosting. [Panduan Docker Compose untuk produksi](https://docs.docker.com/compose/how-tos/production/)

Simpan data MySQL dan `storage/app/employee-files` pada volume persisten. Masukkan `APP_KEY`, `DB_*`, dan SMTP melalui konfigurasi server, dan set `APP_URL` ke domain HTTPS. Cadangkan database dan file privat bersama, jalankan migrasi setelah pemulihan data, lalu uji OTP dan QR dari HP. Pembaruan rutin mencakup membangun ulang image, menerapkan migrasi, memantau log, dan memeriksa cadangan. [Dokumentasi volume Docker](https://docs.docker.com/reference/compose-file/volumes/)
