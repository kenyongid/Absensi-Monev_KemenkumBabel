<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRecapController;
use App\Http\Controllers\AttendanceRecapRequestController;
use App\Http\Controllers\AttendanceReviewController;
use App\Http\Controllers\AttendanceSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PhotoPreviewController;
use App\Http\Controllers\ReviewNotificationController;
use App\Http\Controllers\SupervisorSignatureController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\LimitOutsourcingAccess;
use App\Http\Middleware\RequireEmailOtp;
use App\Support\ReportVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// AWAL Rute publik: login, OTP, dan reset kata sandi
Route::get('/', fn () => redirect('login'));

Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'index')->name('login');
    Route::post('/login', 'authenticate')->middleware('throttle:login')->name('authenticate');
    Route::get('/login/verify', 'showVerification')->name('login.verify');
    Route::post('/login/verify', 'verify')->middleware('throttle:staff-code')->name('login.verify.submit');
    Route::post('/logout', 'logout')->name('logout');
});

Route::controller(PasswordResetController::class)->group(function () {
    Route::get('/lupa-kata-sandi', 'requestLink')->name('password.request');
    Route::post('/lupa-kata-sandi', 'sendLink')->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-kata-sandi/{token}', 'show')->name('password.reset');
    Route::post('/reset-kata-sandi', 'reset')->middleware('throttle:5,1')->name('password.update');
});
// AKHIR Rute publik: login, OTP, dan reset kata sandi

// AWAL Verifikasi dokumen publik dengan tautan bertanda tangan
Route::get('/verifikasi-dokumen', function (Request $request) {
    $type = $request->string('report')->toString();
    abort_unless(isset(ReportVerification::TITLES[$type]), 404);

    return response()->view('reports.verify', [
        'title' => ReportVerification::TITLES[$type],
        'reference' => $request->string('reference'),
        'issued' => $request->string('issued'),
        'fingerprint' => $request->query('fingerprint'),
        'signer' => $request->string('signed_by')->toString(),
    ])->header('Cache-Control', 'no-store');
})->middleware(['signed:relative', 'throttle:30,1'])->name('report.verify');
// AKHIR Verifikasi dokumen publik dengan tautan bertanda tangan

// AWAL QR publik khusus gambar tanda tangan
Route::middleware(['signed:relative', 'throttle:60,1'])->controller(SupervisorSignatureController::class)->group(function () {
    Route::get('/administration/{id}/tanda-tangan', 'leave')->whereNumber('id')->name('administration.signature');
    Route::get('/attendance/recap-requests/{id}/tanda-tangan', 'recap')->whereNumber('id')->name('attendance.recap-requests.signature');
});
// AKHIR QR publik khusus gambar tanda tangan

// AWAL Area aplikasi dengan autentikasi, sesi, OTP, dan batas akses Outsourcing
Route::middleware(['auth', 'auth.session', RequireEmailOtp::class, LimitOutsourcingAccess::class])->group(function () {
    // AWAL Ringkasan kehadiran dan cetak harian
    Route::controller(DashboardController::class)->prefix('dashboard')->group(function () {
        Route::get('/', 'index')->name('dashboard');
        Route::get('/print-today', 'printToday')->name('dashboard.printToday');
    });
    // AKHIR Ringkasan kehadiran dan cetak harian

    // AWAL Notifikasi antrean persetujuan
    Route::get('/notifications/reviews', ReviewNotificationController::class)
        ->middleware('role:admin,supervisor')->name('notifications.reviews');
    // AKHIR Notifikasi antrean persetujuan

    // AWAL Pengelolaan akun dan profil
    Route::resource('admin', AdminController::class)->except('show');
    Route::delete('/admin/{employee}/permanen', [AdminController::class, 'destroyPermanently'])
        ->whereNumber('employee')->name('admin.destroy-permanently');
    Route::delete('/admin/akun/{account}/permanen', [AdminController::class, 'destroyAccountPermanently'])
        ->whereNumber('account')->name('admin.accounts.destroy-permanently');

    Route::controller(UserController::class)->prefix('users/profile')->group(function () {
        Route::get('/', 'show')->name('users.profile');
        Route::put('/', 'update')->name('users.profile.update');
        Route::put('/password', 'updatePassword')->middleware('role:supervisor,user')->name('users.profile.password');
    });
    // AKHIR Pengelolaan akun dan profil

    // AWAL Izin, cuti, dan peninjauan
    Route::prefix('administration')->name('administration.')->controller(AdministrationController::class)->group(function () {
        Route::get('/pending-count', 'getPendingCount')->name('pendingCount');
        Route::get('/{id}/print', 'printLeave')->name('print');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/reject', 'reject')->name('reject');
    });

    Route::resource('administration', AdministrationController::class)->except('show');
    // AKHIR Izin, cuti, dan peninjauan

    // AWAL Presensi, Monev, rekap, dan kalender
    Route::prefix('attendance')->name('attendance.')->group(function () {
        // Presensi harian dan kegiatan Monev
        Route::controller(AttendanceController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/checkin', 'checkIn')->middleware('role:user')->name('checkin');
            Route::post('/checkout', 'checkOut')->middleware('role:user')->name('checkout');

            Route::post('/monev', 'storeMonev')->middleware('role:user')->name('monev.store');
            Route::delete('/monev/{id}', 'destroyMonev')->middleware('role:admin,user')->name('monev.destroy');
            Route::get('/{id}/monev', 'getMonevDetail')->name('monev');
        });

        // Rekap, cetak, dan tinjauan bukti presensi
        Route::get('/recap', [AttendanceRecapController::class, 'recap'])->name('recap');
        Route::get('/print', [AttendanceRecapController::class, 'printRecap'])->name('print');
        Route::post('/recap-requests', [AttendanceRecapRequestController::class, 'store'])
            ->middleware('role:user')->name('recap-requests.store');
        Route::get('/recap-requests', [AttendanceRecapRequestController::class, 'index'])
            ->middleware('role:admin,supervisor')->name('recap-requests.index');
        Route::post('/recap-requests/{recapRequest}/review', [AttendanceRecapRequestController::class, 'review'])
            ->middleware('role:admin,supervisor')->name('recap-requests.review');
        Route::get('/recap-requests/{recapRequest}/print', [AttendanceRecapController::class, 'printApprovedRecap'])
            ->middleware('role:admin,supervisor,user')->name('recap-requests.print');
        Route::patch('/{attendance}/review', [AttendanceReviewController::class, 'update'])
            ->middleware('role:admin,supervisor')
            ->name('review');

        Route::controller(AttendanceSettingsController::class)->group(function () {
            // Pengaturan lokasi dan jam reguler
            Route::get('/settings', 'settings')->name('settings');
            Route::post('/settings', 'updateSettings')->name('settings.update');
            Route::post('/calibrate-office', 'calibrateOffice')->name('calibrate');

            // Hari libur, peringatan, dan agenda Kanwil
            Route::post('/holidays', 'saveHoliday')->name('holidays.store');
            Route::delete('/holidays/{date}', 'deleteHoliday')
                ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}')
                ->name('holidays.destroy');

            Route::middleware('role:admin')->group(function () {
                Route::post('/commemorations', 'saveCommemoration')->name('commemorations.store');
                Route::delete('/commemorations/{id}', 'deleteCommemoration')
                    ->whereNumber('id')
                    ->name('commemorations.destroy');

                Route::post('/agendas', 'saveAgenda')->name('agendas.store');
                Route::delete('/agendas/{date}', 'deleteAgenda')
                    ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}')
                    ->name('agendas.destroy');
            });
        });
    });
    // AKHIR Presensi, Monev, rekap, dan kalender

    // AWAL Akses berkas privat melalui controller terotorisasi
    Route::get('/photo-preview/{path}', PhotoPreviewController::class)
        ->where('path', '.+')
        ->name('photo.preview');
    // AKHIR Akses berkas privat melalui controller terotorisasi
});
// AKHIR Area aplikasi dengan autentikasi, sesi, OTP, dan batas akses Outsourcing
