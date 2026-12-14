# Panduan Developer SIJARIN

Baca [README utama](README.md) untuk prasyarat, langkah instalasi, dan hak akses aplikasi. Panduan ini membantu tim unit lain menemukan kode yang perlu diubah dan menguji dampaknya.

## Mulai dari fitur yang akan diubah

| Fitur | Titik masuk backend | Tampilan dan aset |
| --- | --- | --- |
| Login, OTP, dan reset kata sandi | [AuthController](app/Http/Controllers/AuthController.php), [PasswordResetController](app/Http/Controllers/PasswordResetController.php), [RequireEmailOtp](app/Http/Middleware/RequireEmailOtp.php) | [Form autentikasi](resources/views/auth), [layout autentikasi](resources/views/components/layouts/auth.blade.php), [CSS autentikasi](resources/css/login.css) |
| Dashboard pemantauan | [DashboardController](app/Http/Controllers/DashboardController.php) | [Halaman dashboard](resources/views/dashboard.blade.php), [partials](resources/views/dashboard), [skrip](public/js/dashboard.js) |
| Presensi harian dan Monev | [AttendanceController](app/Http/Controllers/AttendanceController.php), [WorkCalendar](app/Support/WorkCalendar.php), [SecurityShift](app/Support/SecurityShift.php) | [Presensi harian](resources/views/attendance/daily), [GPS dan presensi](public/js/attendance-daily.js), [kamera Monev](public/js/monev-camera.js) |
| Rekap dan cetak presensi–Monev | [AttendanceRecapController](app/Http/Controllers/AttendanceRecapController.php), [ReportVerification](app/Support/ReportVerification.php) | [Rekap](resources/views/attendance/recap.blade.php), [partials rekap](resources/views/attendance/recap), [cetak](resources/views/attendance/print.blade.php) |
| Pengaturan presensi dan hari libur | [AttendanceSettingsController](app/Http/Controllers/AttendanceSettingsController.php) | [Pengaturan](resources/views/attendance/settings.blade.php), [kalender](resources/views/attendance/daily/calendar.blade.php) |
| Izin, cuti, dan peninjauan | [AdministrationController](app/Http/Controllers/AdministrationController.php), [LeaveSubmitted](app/Notifications/LeaveSubmitted.php) | [Form, daftar, dan cetak](resources/views/administration), [dialog peninjauan](public/js/administration.js) |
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
- Admin dan Kabag dapat menandai catatan di rekap untuk tinjauan manual. Foto dan lokasi dari perangkat adalah bukti pendukung. Tinjauan tidak mengubah status kehadiran.
- QR laporan baru menandatangani sidik SHA-256 dari HTML cetak sebelum QR dan sidik itu sendiri disisipkan. Sidik dapat dilihat di halaman verifikasi dan metadata HTML. QR lama tetap memverifikasi referensi terbit. Sidik naskah tidak setara dengan tanda tangan digital pada PDF hasil cetak.

- Pegawai memproses data sendiri. Admin dan Kabag mendapat aksi peninjauan. Outsourcing memiliki akses baca dan cakupan historis berdasarkan perusahaan. Terapkan pembatasan pada query atau controller, termasuk permintaan langsung ke URL, file, dan laporan.
- Gunakan zona waktu Asia/Jakarta dan WorkCalendar untuk jadwal. Periksa aturan Satpam saat mengubah presensi atau cuti. Pengajuan cuti tahunan yang pending dan disetujui dihitung terhadap 24 hari kerja pada masing-masing tahun kalender. Saat menyimpan, memperbarui, atau menyetujui, pertahankan transaksi dan kunci baris pengguna yang menyelaraskan kuota dengan presensi.
- Foto dan lampiran disimpan di disk employee-files dengan root storage/app/employee-files. Rute photo.preview menangani otorisasi akses. Direktori tersebut harus tetap berada di luar direktori web public.
- Admin wajib OTP email. Kabag juga wajib jika AUTH_STAFF_EMAIL_VERIFICATION aktif. Saat mengubah login, uji kredensial salah, akun nonaktif, OTP salah atau kedaluwarsa, dan pengalihan sesuai peran.
- Atur APP_URL ke origin publik ber-HTTPS pada produksi agar tautan reset mengarah ke domain yang benar. Atur APP_DEBUG=false dan SESSION_SECURE_COOKIE=true untuk produksi HTTPS. ADMIN_SUPPORT_WHATSAPP adalah nomor dukungan publik berkode negara yang ditampilkan pada footer.

## Panduan pengaturan jam presensi

Admin membuka **Absensi → Pengaturan absensi → Jadwal presensi reguler**. Semua jam memakai WIB dan diisi berurutan dalam hari kerja yang sama.

| Field database | Label di form | Aturan |
| --- | --- | --- |
| `check_in_start` | Jam buka absen masuk | Kirim absen mulai jam ini. Contoh 06.00. |
| `check_in_end` | Batas masuk tepat waktu | Absen tepat pada batas masih tepat waktu. Absen setelah batas tetap dicatat sebagai terlambat. Contoh 08.30. |
| `check_out_start` | Jam buka absen pulang | Absen pulang tersedia mulai jam ini setelah absen masuk dan memenuhi syarat Monev. Contoh 16.00. |

- `AttendanceSettingsController::updateSettings` menormalkan masukan ke `HH:mm:ss` dan memastikan jam buka masuk ≤ batas tepat waktu ≤ jam buka pulang. Simpan nama field di atas untuk kompatibilitas dengan database lama.
- `AttendanceController::checkIn` dan `checkOut` memakai data `OfficeSetting` untuk presensi reguler. Satpam mengikuti jadwal di `app/Support/SecurityShift.php`, termasuk shift malam yang berakhir esok hari.
- Batas pengisian Monev reguler pukul 15.30 WIB dan pengisian ditutup setelah absen pulang. Absen pulang mensyaratkan minimal lima kegiatan. Ketentuannya ada di `AttendanceController`.
- Jika mengubah jadwal, uji satu detik sebelum dan tepat pada jam buka masuk/pulang, tepat dan sesudah batas tepat waktu, input yang terbalik, serta shift malam Satpam.

## Migration, seeder, dan pemindahan data

| Kebutuhan | Langkah |
| --- | --- |
| Instalasi kosong | Jalankan `php artisan migrate`. Migration menyiapkan skema, kalender awal, dan pengaturan kantor awal. Jalankan `php artisan db:seed` bila perlu melengkapi divisi referensi. Siapkan Admin aktif melalui prosedur unit TIK dengan email penerima OTP. |
| Memindahkan SIJARIN yang sudah digunakan | Pulihkan dump database asli beserta tabel `migrations` dan salin direktori berkas privat. Periksa `php artisan migrate:status`, lalu jalankan migration yang masih tertunda. Akun, riwayat presensi dan Monev, pengajuan, agenda, serta lokasi yang dikalibrasi berasal dari backup tersebut. |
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

~~~powershell
php artisan test
php artisan route:list -v
php artisan view:cache
php artisan view:clear
npm run build
git diff --check
~~~

Untuk perubahan presensi atau Monev, cek lokasi, kamera depan dan belakang, dan satu alur kirim dari HP melalui HTTPS. Untuk rekap, cek hasil kosong, filter, cetak, dan hak akses lintas akun. Untuk izin, cek hari kerja ke-24 dan ke-25, lintas tahun, persetujuan, penolakan, serta pemulihan kuota. Gunakan akun pengujian dan mailer uji saat mencoba notifikasi.

Dalam catatan perubahan, tulis fitur yang diubah, migrasi atau konfigurasi yang diperlukan, serta hasil uji yang betul-betul dijalankan.

## Penyiapan hosting

Untuk upload foto profil hingga 5 MB, setel `upload_max_filesize=5M` dan `post_max_size=8M` atau lebih pada PHP yang melayani website. Muat ulang layanan PHP setelah mengubah konfigurasi.

1. Arahkan document root domain ke direktori `public/`. Siapkan HTTPS dan pastikan PHP dapat menulis ke `storage/` serta `bootstrap/cache/`. Jika HTTPS berhenti di reverse proxy terpisah, konfigurasikan alamat proxy tepercaya sesuai topologi hosting. Verifikasi redirect dan URL yang dihasilkan memakai HTTPS.
2. Setel `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke origin HTTPS sebenarnya, dan `SESSION_SECURE_COOKIE=true` di lingkungan server. Gunakan kredensial database dan SMTP produksi. Pertahankan `APP_KEY` dari instalasi yang dipindahkan melalui penyimpanan rahasia. Buat kunci baru hanya untuk instalasi baru.
3. Cadangkan database serta `storage/app/employee-files` bersama-sama. Untuk instalasi lama yang masih menyimpan lampiran di `storage/app/public`, sertakan direktori itu di cadangan dan pemindahan agar migrasi penyimpanan privat dapat memprosesnya. Uji pemulihan salinan di staging sebelum menjalankan migrasi produksi.
4. Instal dependensi PHP produksi dengan `composer install --no-dev --optimize-autoloader`. Bangun aset dengan `npm ci` dan `npm run build` di lingkungan build, lalu sertakan `public/build` dalam hasil deploy. Setelah cadangan dan konfigurasi tersedia, jalankan `php artisan config:clear`, `php artisan migrate --force`, dan `php artisan config:cache`.
5. Uji dari HP melalui HTTPS. Masuk sebagai pegawai, ambil foto dengan kamera dan lokasi, kirim Monev, absen pulang, dan buka satu foto lama dengan akun yang berwenang. Uji juga OTP Admin, reset kata sandi lewat email sungguhan, serta pengajuan izin dengan lampiran.
6. Catat durasi dari klik Masuk hingga form OTP muncul dan waktu email tiba. Bandingkan juga durasi pengajuan cuti dengan dan tanpa pengiriman notifikasi pada staging. Pertimbangkan antrean untuk notifikasi pengajuan setelah ada data perlambatan dan layanan worker siap. OTP tetap dikirim ketika login.
