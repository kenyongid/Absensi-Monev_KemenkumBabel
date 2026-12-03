<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRecapController;
use App\Http\Controllers\AttendanceSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PhotoPreviewController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\LimitOutsourcingAccess;
use App\Http\Middleware\RequireEmailOtp;
use App\Support\ReportVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
  return redirect('login');
});


Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:login')->name('authenticate');
Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'requestLink'])->name('password.request');
Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-kata-sandi/{token}', [PasswordResetController::class, 'show'])->name('password.reset');
Route::post('/reset-kata-sandi', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
Route::get('/login/verify', [AuthController::class, 'showVerification'])->name('login.verify');
Route::post('/login/verify', [AuthController::class, 'verify'])->middleware('throttle:staff-code')->name('login.verify.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/verifikasi-dokumen', function (Request $request) {
  $type = $request->string('report')->toString();
  abort_unless(isset(ReportVerification::TITLES[$type]), 404);
  return response()->view('reports.verify', [
    'title' => ReportVerification::TITLES[$type],
    'reference' => $request->string('reference'),
    'issued' => $request->string('issued'),
  ])->header('Cache-Control', 'no-store');
})->middleware(['signed:relative', 'throttle:30,1'])->name('report.verify');


Route::middleware(['auth', 'auth.session', RequireEmailOtp::class, LimitOutsourcingAccess::class])->group(function () {
  Route::get('/photo-preview/{path}', PhotoPreviewController::class)->where('path', '.+')->name('photo.preview');
  Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
  Route::get('/dashboard/print-today', [DashboardController::class, 'printToday'])->name('dashboard.printToday');
  Route::resource('admin', AdminController::class)->except('show');
  Route::get('/users/profile', [UserController::class, 'show'])->name('users.profile');
  Route::put('/users/profile', [UserController::class, 'update'])->name('users.profile.update');
  Route::put('/users/profile/password', [UserController::class, 'updatePassword'])->middleware('role:supervisor,user')->name('users.profile.password');

  // Administration (Pengajuan Izin & Cuti Non-ASN)
  Route::get('/administration/pending-count', [AdministrationController::class, 'getPendingCount'])->name('administration.pendingCount');
  Route::get('/administration/{id}/print', [AdministrationController::class, 'printLeave'])->name('administration.print');
  Route::post('/administration/{id}/approve', [AdministrationController::class, 'approve'])->name('administration.approve');
  Route::post('/administration/{id}/reject', [AdministrationController::class, 'reject'])->name('administration.reject');
  Route::resource('administration', AdministrationController::class)->except('show');

  // Attendance & Monev Non-ASN
  Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
  Route::post('/attendance/holidays', [AttendanceSettingsController::class, 'saveHoliday'])->name('attendance.holidays.store');
  Route::delete('/attendance/holidays/{date}', [AttendanceSettingsController::class, 'deleteHoliday'])
      ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}')->name('attendance.holidays.destroy');
  Route::post('/attendance/checkin', [AttendanceController::class, 'checkIn'])->middleware('role:user')->name('attendance.checkin');
  Route::post('/attendance/checkout', [AttendanceController::class, 'checkOut'])->middleware('role:user')->name('attendance.checkout');
  Route::post('/attendance/monev', [AttendanceController::class, 'storeMonev'])->middleware('role:user')->name('attendance.monev.store');
  Route::delete('/attendance/monev/{id}', [AttendanceController::class, 'destroyMonev'])->middleware('role:admin,user')->name('attendance.monev.destroy');
  Route::get('/attendance/recap', [AttendanceRecapController::class, 'recap'])->name('attendance.recap');
  Route::get('/attendance/print', [AttendanceRecapController::class, 'printRecap'])->name('attendance.print');
  Route::get('/attendance/{id}/monev', [AttendanceController::class, 'getMonevDetail'])->name('attendance.monev');
  Route::get('/attendance/settings', [AttendanceSettingsController::class, 'settings'])->name('attendance.settings');
  Route::post('/attendance/settings', [AttendanceSettingsController::class, 'updateSettings'])->name('attendance.settings.update');
  Route::post('/attendance/calibrate-office', [AttendanceSettingsController::class, 'calibrateOffice'])->name('attendance.calibrate');

});
