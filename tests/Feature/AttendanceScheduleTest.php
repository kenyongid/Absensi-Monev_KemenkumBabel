<?php

namespace Tests\Feature;

use App\Models\Administration;
use App\Models\Attendance;
use App\Models\MonevActivity;
use App\Models\OfficeSetting;
use App\Models\RecapRequest;
use App\Models\User;
use App\Support\AnnualLeaveQuota;
use App\Support\SecurityShift;
use App\Support\WorkCalendar;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AttendanceScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'auth.staff_email_verification' => false,
        ]);
        DB::purge('sqlite');
        Storage::fake('employee-files');
        $this->at('2026-12-14 06:30:00');

        foreach ([
            '2014_10_12_000000_create_users_table',
            '2014_10_12_100000_create_password_reset_tokens_table',
            '2024_10_28_043947_add_role_to_users_table',
            '2025_02_06_075009_create_administrations_table',
            '2026_11_24_000002_create_attendances_and_office_settings_table',
            '2026_11_24_000003_update_administrations_for_non_asn',
            '2026_11_24_000006_create_monev_activities_table',
            '2026_11_30_000001_add_shift_to_attendances_table',
            '2026_12_01_000001_create_attendance_holidays_table',
            '2026_12_07_000002_create_attendance_commemorations_table',
            '2026_12_07_000003_create_attendance_agendas_table',
            '2026_12_14_000002_update_regular_attendance_hours',
            '2026_12_15_000002_add_approved_work_dates_to_administrations',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }

        // Profil minimal untuk menguji aturan divisi tanpa skema Task/Project lama.
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id');
            $table->unsignedBigInteger('outsourcing_company_id')->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
        });
        Schema::create('outsourcing_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
    }

    public function test_weekday_checkin_and_monev_time_boundaries(): void
    {
        $this->actingAs($this->account('user', 'Duta Layanan'));
        $this->at('2026-12-14 06:29:59');
        $this->postJson(route('attendance.checkin'), $this->photo())
            ->assertUnprocessable()->assertJsonValidationErrors('check_in_start');

        $this->at('2026-12-14 07:30:00');
        $this->postJson(route('attendance.checkin'), $this->photo())->assertOk();
        $this->assertSame('tepat_waktu', Attendance::whereDate('date', '2026-12-14')->value('check_in_status'));
        $this->completeWorkday('2026-12-14', '16:00', '16:30');

        $this->at('2026-12-15 07:30:01');
        $this->postJson(route('attendance.checkin'), $this->photo())->assertOk();
        $this->assertSame('terlambat', Attendance::whereDate('date', '2026-12-15')->value('check_in_status'));
    }

    public function test_friday_requires_office_location_and_closes_earlier(): void
    {
        $this->actingAs($this->account('user', 'Driver'));
        $this->at('2026-12-18 06:30:00');
        $this->postJson(route('attendance.checkin'), array_replace($this->photo(), ['latitude' => 0, 'longitude' => 0]))
            ->assertUnprocessable();
        $this->get(route('attendance.index'))->assertOk()->assertSee('10:30 WIB');
        $this->postJson(route('attendance.checkin'), $this->photo())->assertOk();
        $this->completeWorkday('2026-12-18', '10:00', '10:30');
    }

    public function test_satpam_night_shift_checks_out_against_its_start_date(): void
    {
        $this->actingAs($this->account('user', 'Satpam'));
        $this->at('2026-12-14 18:30:00');
        $this->get(route('attendance.index'))->assertOk()
            ->assertSee('Shift 1 (06:30–18:30 WIB)')
            ->assertSee('Shift 2 (18:30–06:30 WIB)');
        $this->postJson(route('attendance.checkin'), $this->photo() + ['shift' => 'siang'])
            ->assertUnprocessable()->assertJsonValidationErrors('shift');
        $this->postJson(route('attendance.checkin'), $this->photo() + ['shift' => 'malam_12'])->assertOk();
        $record = Attendance::firstOrFail();
        for ($activity = 1; $activity <= 5; $activity++) {
            $this->postJson(route('attendance.monev.store'), ['activity_description' => "Kegiatan shift {$activity}"])->assertOk();
        }

        $this->at('2026-12-15 06:29:59');
        $this->get(route('attendance.index'))->assertOk()->assertSee('Shift 2 · 14/12/2026')->assertSee('pukul 06:30 WIB');
        $this->postJson(route('attendance.checkout'), $this->photo() + ['attendance_id' => $record->id])->assertUnprocessable();
        $this->at('2026-12-15 06:30:00');
        $this->postJson(route('attendance.checkout'), $this->photo() + ['attendance_id' => $record->id])->assertOk();
        $this->assertSame('06:30:00', Attendance::whereDate('date', '2026-12-14')->value('check_out_time'));
        $this->assertSame('06:00', SecurityShift::endsAt('malam', Carbon::parse('2026-12-14'))->format('H:i'));
        $this->assertSame('18:30', SecurityShift::endsAt('siang_12', Carbon::parse('2026-12-14'))->format('H:i'));
    }

    public function test_annual_leave_reserves_twelve_workdays_per_year(): void
    {
        $this->actingAs($this->account('user', 'Petugas Kebersihan'));
        $leave = [
            'leave_category' => 'cuti_tahunan',
            'start_date' => '2026-12-14',
            'end_date' => '2026-12-30',
            'description' => 'Pengajuan cuti tahunan untuk pengujian.',
        ];
        $this->post(route('administration.store'), $leave)->assertRedirect(route('administration.index'));
        $this->assertSame(12, (int) Administration::firstOrFail()->lama_hari_cuti);
        $this->get(route('administration.index'))->assertOk()->assertSee('Menunggu persetujuan 12 hari kerja')
            ->assertSee('Tersedia untuk pengajuan lain 0 hari kerja');
        $this->postJson(route('administration.store'), array_replace($leave, ['start_date' => '2026-12-31', 'end_date' => '2026-12-31']))
            ->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->assertDatabaseCount('administrations', 1);
    }

    public function test_annual_leave_balance_decreases_on_approval_and_recovers_on_removal(): void
    {
        $this->prepareApprovalSchema();
        $employee = $this->account('user', 'Driver');
        $supervisor = $this->account('supervisor', 'Supervisor');
        $leave = [
            'leave_category' => 'cuti_tahunan', 'start_date' => '2026-12-14', 'end_date' => '2026-12-16',
            'description' => 'Keperluan keluarga pegawai.',
        ];
        $this->actingAs($employee)->post(route('administration.store'), $leave)->assertSessionHasNoErrors();
        $record = Administration::firstOrFail();
        $this->get(route('administration.index'))->assertOk()->assertSee('<strong>12 hari kerja</strong>', false)
            ->assertSee('Menunggu persetujuan 3 hari kerja');
        $this->actingAs($supervisor)->post(route('administration.approve', $record))->assertSessionHasNoErrors();
        $this->assertSame(['2026-12-14', '2026-12-15', '2026-12-16'], $record->fresh()->approved_work_dates);
        $this->actingAs($employee)->get(route('administration.index'))->assertOk()
            ->assertSee('<strong>9 hari kerja</strong>', false)->assertSee('Disetujui 3 hari kerja');

        DB::table('attendance_holidays')->insert(['date' => '2026-12-16', 'name' => 'Libur baru']);
        $this->assertSame(9, AnnualLeaveQuota::balance($employee, 2026)['remaining']);
        $this->actingAs($supervisor)->delete(route('administration.destroy', $record))->assertRedirect();
        $this->assertSame(12, AnnualLeaveQuota::balance($employee, 2026)['remaining']);
        $this->assertSame(0, Attendance::where('user_id', $employee->id)->where('status', 'izin')->count());

        $this->actingAs($employee)->post(route('administration.store'), array_replace($leave, [
            'start_date' => '2026-12-31', 'end_date' => '2027-01-04',
        ]))->assertSessionHasNoErrors();
        $crossYear = Administration::firstOrFail();
        $this->get(route('administration.index'))->assertOk()->assertSee('Sisa cuti tahunan 2027');
        $this->actingAs($supervisor)->post(route('administration.approve', $crossYear))->assertSessionHasNoErrors();
        $this->assertSame(['2026-12-31', '2027-01-04'], $crossYear->fresh()->approved_work_dates);
        $this->assertSame(11, AnnualLeaveQuota::balance($employee, 2026)['remaining']);
        $this->assertSame(11, AnnualLeaveQuota::balance($employee, 2027)['remaining']);

        $rejected = $this->createLeave($employee, '2026-12-17');
        $this->post(route('administration.reject', $rejected), ['approver_note' => 'Pengajuan ditolak untuk uji.'])->assertSessionHasNoErrors();
        $this->assertSame(11, AnnualLeaveQuota::balance($employee, 2026)['remaining']);
    }

    public function test_approved_sick_leave_and_annual_leave_share_one_quota(): void
    {
        $this->prepareApprovalSchema();
        $employee = $this->account('user', 'Petugas Kebersihan');
        $supervisor = $this->account('supervisor', 'Supervisor');
        $this->createLeave($employee, '2026-12-16')->update([
            'leave_category' => 'cuti_sakit', 'end_date' => '2026-12-21',
            'lama_hari_cuti' => 4, 'status' => 'approved',
        ]);

        $this->actingAs($employee)->get(route('administration.index'))->assertOk()
            ->assertSee('<strong>8 hari kerja</strong>', false)->assertSee('Disetujui 4 hari kerja')
            ->assertDontSee('data-leave-quota-fields disabled', false);

        $annualLeave = [
            'leave_category' => 'cuti_tahunan', 'start_date' => '2026-12-01', 'end_date' => '2026-12-10',
            'description' => 'Pengajuan cuti tahunan keluarga.',
        ];
        $this->post(route('administration.store'), $annualLeave)->assertSessionHasNoErrors();
        $request = Administration::where('status', 'pending')->firstOrFail();
        $this->get(route('administration.edit', $request))->assertOk()
            ->assertDontSee('data-leave-quota-submit disabled', false);
        $this->put(route('administration.update', $request), $annualLeave)->assertSessionHasNoErrors();

        $oneMoreDay = array_replace($annualLeave, ['start_date' => '2026-12-31', 'end_date' => '2026-12-31']);
        $this->postJson(route('administration.store'), array_replace($oneMoreDay, ['leave_category' => 'cuti_sakit']))
            ->assertUnprocessable()->assertJsonValidationErrors('end_date');

        $this->actingAs($supervisor)->post(route('administration.approve', $request))->assertSessionHasNoErrors();
        $this->actingAs($employee)->get(route('administration.index'))->assertOk()
            ->assertSee('<strong>0 hari kerja</strong>', false)->assertSee('Maaf, jatah cuti kamu sudah habis')
            ->assertSee('data-leave-quota-fields disabled', false)->assertSee('data-leave-quota-submit disabled', false);

        foreach (AnnualLeaveQuota::CATEGORIES as $category) {
            $this->postJson(route('administration.store'), array_replace($oneMoreDay, ['leave_category' => $category]))
                ->assertUnprocessable()->assertJsonValidationErrors('end_date')
                ->assertJsonPath('errors.end_date.0', 'Maaf, jatah cuti kamu sudah habis untuk tahun 2026.');
        }
        $this->assertDatabaseCount('administrations', 2);
        $this->assertSame(12, AnnualLeaveQuota::balance($employee, 2027)['remaining']);
        $this->post(route('administration.store'), array_replace($oneMoreDay, ['leave_category' => 'izin_pribadi']))
            ->assertSessionHasNoErrors();
    }

    public function test_calendar_pins_expire_after_their_date_in_jakarta(): void
    {
        DB::table('attendance_agendas')->insert([
            'date' => '2026-12-22', 'title' => 'Agenda uji', 'note' => 'Catatan tetap bisa dilihat di kalender.',
        ]);
        DB::table('attendance_holidays')->insert(['date' => '2026-12-22', 'name' => 'Libur uji']);
        DB::table('attendance_commemorations')->insert([
            'date' => '2025-12-22', 'name' => 'Peringatan berulang uji', 'repeats_yearly' => true,
        ]);

        $this->actingAs($this->account('user', 'Duta Layanan'));
        $this->at('2026-12-22 23:59:59');
        $this->get(route('attendance.index'))->assertOk()
            ->assertViewHas('announcedAgendas', fn ($items) => $items->has('2026-12-22'))
            ->assertViewHas('announcedCommemorations', fn ($items) => $items->get('2026-12-22')->contains('name', 'Peringatan berulang uji'))
            ->assertViewHas('upcomingHolidays', fn ($items) => $items->has('2026-12-22'));

        $this->at('2026-12-23 00:00:00');
        $this->get(route('attendance.index'))->assertOk()
            ->assertDontSee('data-calendar-pin-date="2026-12-22"', false)
            ->assertDontSee('id="agendas-title"', false)->assertDontSee('id="commemorations-title"', false)
            ->assertSee('Catatan tetap bisa dilihat di kalender.')->assertSee('Peringatan berulang uji')->assertSee('Libur uji')
            ->assertSee('data-calendar-pin-date="2026-12-25"', false);

        $this->at('2027-12-22 10:00:00');
        $this->get(route('attendance.index'))->assertOk()
            ->assertViewHas('announcedCommemorations', fn ($items) => $items->get('2027-12-22')->contains('name', 'Peringatan berulang uji'));

        $admin = $this->account('admin');
        $this->actingAs($admin)->withSession(['email_otp_verified' => $admin->emailOtpSessionKey()])
            ->get(route('attendance.index', ['calendar_month' => '2026-12']))->assertOk()
            ->assertSee('id="agenda-2026-12-22"', false)->assertSee('Atur agenda Kanwil')
            ->assertSee('Atur libur')->assertSee('Atur hari peringatan');
    }

    public function test_employee_calendar_colors_attendance_and_keeps_overlapping_events_visible(): void
    {
        $this->at('2026-12-08 08:00:00');
        $employee = $this->account('user', 'Driver');
        Attendance::create([
            'user_id' => $employee->id, 'date' => '2026-12-09', 'check_in_time' => '08:00:00', 'status' => 'terlambat',
        ]);
        $this->createLeave($employee, '2026-12-10')->update(['status' => 'approved']);
        DB::table('attendance_commemorations')->insert([
            ['date' => '2026-12-12', 'name' => 'Peringatan saat libur'],
            ['date' => '2026-12-17', 'name' => 'Peringatan mendatang'],
        ]);

        $this->at('2026-12-16 09:00:00');
        $response = $this->actingAs($employee)->get(route('attendance.index'))->assertOk()
            ->assertSee(config('app.brand_description'))
            ->assertSee('data-calendar-tone="commemoration">Peringatan saat libur', false);
        foreach (['2026-12-09' => 'present', '2026-12-10' => 'leave', '2026-12-11' => 'absent',
            '2026-12-12' => 'holiday', '2026-12-17' => 'commemoration'] as $date => $tone) {
            $this->assertMatchesRegularExpression('/<td class="calendar-day[^>]*data-calendar-tone="' . $tone
                . '"[^>]*>\s*<time datetime="' . $date . '"/', $response->getContent());
        }
        foreach (['2026-12-07', '2026-12-16', '2026-12-18'] as $date) {
            $this->assertMatchesRegularExpression('/<td class="calendar-day border align-top p-2"\s*>\s*<time datetime="'
                . $date . '"/', $response->getContent());
        }

        $this->at('2026-12-16 16:30:00');
        $closedDay = $this->get(route('attendance.index'))->assertOk();
        $this->assertMatchesRegularExpression('/data-calendar-tone="absent"[^>]*>\s*<time datetime="2026-12-16"/', $closedDay->getContent());
    }

    public function test_monitors_see_friday_hours_and_cannot_submit_presensi(): void
    {
        $this->at('2026-12-18 08:00:00');
        foreach (['admin', 'supervisor', 'outsourcing'] as $role) {
            $user = $this->account($role);
            $this->actingAs($user)->withSession(['email_otp_verified' => $user->emailOtpSessionKey()])
                ->get(route('attendance.index'))->assertOk()->assertSee('Jumat 06:30–10:30 WIB')->assertDontSee('id="formCheckIn"', false);
            $this->postJson(route('attendance.checkin'), $this->photo())->assertForbidden();
        }
    }

    public function test_public_leave_qr_returns_only_the_supervisor_signature_at_approval(): void
    {
        $this->prepareApprovalSchema();
        $admin = $this->account('admin');
        $first = $this->account('supervisor', 'Supervisor');
        $second = $this->account('supervisor', 'Supervisor');
        $employee = $this->account('user', 'Driver');
        $leaveA = $this->createLeave($employee, '2026-12-14');
        $leaveB = $this->createLeave($employee, '2026-12-15');

        $this->actingAs($second)->put(route('admin.update', $second->employee->id), [
            'signature' => UploadedFile::fake()->image('ditolak.png'),
        ])->assertForbidden();
        $this->actingAs($admin)->withSession(['email_otp_verified' => $admin->emailOtpSessionKey()]);
        $this->get(route('admin.edit', $first->employee->id))->assertOk()
            ->assertSee('Tanda tangan Supervisor')->assertDontSee('Simpan tanda tangan');
        $this->putJson(route('admin.update', $employee->employee->id), [
            'signature' => UploadedFile::fake()->image('ditolak.png'),
        ])->assertUnprocessable()->assertJsonValidationErrors('signature');
        $pathA = $this->uploadSignature($first, 20);
        $pathB = $this->uploadSignature($second, 30);
        $this->postJson(route('administration.approve', $leaveB))->assertUnprocessable()->assertJsonValidationErrors('supervisor_id');
        $this->post(route('administration.approve', $leaveB), ['supervisor_id' => $second->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('administrations', [
            'id' => $leaveB->id, 'approver_id' => $admin->id, 'signer_id' => $second->id, 'signer_signature_path' => $pathB,
        ]);

        $this->actingAs($first)->postJson(route('administration.approve', $leaveA), ['supervisor_id' => $second->id])
            ->assertUnprocessable()->assertJsonValidationErrors('supervisor_id');
        $this->post(route('administration.approve', $leaveA))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('administrations', [
            'id' => $leaveA->id, 'approver_id' => $first->id, 'signer_id' => $first->id, 'signer_signature_path' => $pathA,
        ]);
        $this->get(route('dashboard.printToday', ['date' => '2026-12-14']))->assertOk()
            ->assertSee('kemenkum.png')->assertSee('Kantor Wilayah Bangka Belitung');
        $this->actingAs($admin)->withSession(['email_otp_verified' => $admin->emailOtpSessionKey()]);
        $this->assertNotSame($pathA, $this->uploadSignature($first, 40));
        $urlA = URL::signedRoute('administration.signature', ['id' => $leaveA->id], absolute: false);
        $urlB = URL::signedRoute('administration.signature', ['id' => $leaveB->id], absolute: false);
        $this->actingAs($employee)->get(route('administration.print', $leaveA))->assertOk()
            ->assertSee($first->name)->assertSee('Pindai QR tanda tangan')->assertSee($urlA)
            ->assertSee('kemenkum.png')->assertSee('Kantor Wilayah Bangka Belitung')
            ->assertDontSee('Referensi penerbitan')->assertDontSee('data:image/', false);
        $this->get(route('administration.print', $leaveB))->assertOk()
            ->assertSee($second->name)->assertSee($urlB);
        $this->get(route('photo.preview', $pathA))->assertNotFound();

        $legacy = $this->createLeave($employee, '2026-12-16');
        $legacy->update(['status' => 'approved', 'approver_id' => $first->id]);
        $this->get(route('administration.print', $legacy))->assertOk()
            ->assertSee($first->name)->assertDontSee('Pindai QR tanda tangan');

        $this->actingAs($this->account('user'))->get(route('administration.print', $leaveA))->assertForbidden();
        auth()->logout();
        $this->get(route('administration.print', $leaveA))->assertRedirect(route('login'));
        $this->get(route('administration.signature', $leaveA))->assertForbidden();
        $this->get(str_replace('/'.$leaveA->id.'/tanda-tangan', '/'.$leaveB->id.'/tanda-tangan', $urlA))->assertForbidden();
        $imageA = $this->get($urlA)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertSame(20, getimagesizefromstring($imageA->getContent())[0]);
        $imageB = $this->get($urlB)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(30, getimagesizefromstring($imageB->getContent())[0]);
        $this->get(URL::signedRoute('administration.signature', ['id' => $legacy->id], absolute: false))->assertNotFound();
    }

    public function test_employee_requests_recap_before_print_and_changed_content_needs_review_again(): void
    {
        $this->prepareApprovalSchema();
        $employee = $this->account('user', 'Driver');
        $other = $this->account('user');
        $admin = $this->account('admin');
        $supervisor = $this->account('supervisor', 'Supervisor');
        $period = ['year' => 2026, 'month' => 12];
        MonevActivity::create([
            'user_id' => $employee->id, 'date' => '2026-12-14', 'time' => '08:30:00', 'activity_description' => 'Kegiatan asli',
        ]);

        $this->actingAs($employee)->get(route('attendance.print', $period))->assertForbidden();
        $this->get(route('attendance.recap', $period))->assertOk()->assertSee('Ajukan ke Supervisor');
        $this->post(route('attendance.recap-requests.store'), $period)->assertRedirect(route('attendance.recap', $period));
        $recap = RecapRequest::firstOrFail();
        $this->get(route('attendance.recap-requests.print', $recap))->assertStatus(409);
        $this->postJson(route('attendance.recap-requests.review', $recap), ['decision' => 'approve'])->assertForbidden();

        $this->actingAs($supervisor)->get(route('attendance.recap-requests.index'))->assertOk()->assertSee($employee->name);
        $this->actingAs($admin)->withSession(['email_otp_verified' => $admin->emailOtpSessionKey()]);
        $this->uploadSignature($supervisor, 40);
        $this->post(route('attendance.recap-requests.review', $recap), [
            'decision' => 'approve', 'supervisor_id' => $supervisor->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('recap_requests', [
            'id' => $recap->id, 'status' => 'approved', 'reviewer_id' => $admin->id, 'signer_id' => $supervisor->id,
        ]);
        $qrUrl = URL::signedRoute('attendance.recap-requests.signature', [
            'id' => $recap->id, 'version' => $recap->fresh()->signatureVersion(),
        ], absolute: false);
        $this->actingAs($other)->get(route('attendance.recap-requests.print', $recap))->assertForbidden();
        auth()->logout();
        $qr = $this->get($qrUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(40, getimagesizefromstring($qr->getContent())[0]);
        $this->get(route('attendance.recap-requests.signature', $recap->id))->assertForbidden();
        $this->actingAs($employee)->get(route('attendance.recap-requests.print', $recap))->assertOk()
            ->assertSee('Kegiatan asli')->assertSee($supervisor->name)->assertSee('Pindai QR tanda tangan')->assertSee($qrUrl)
            ->assertSee('kemenkum.png')->assertSee('Kantor Wilayah Bangka Belitung')
            ->assertDontSee('data:image/', false)->assertDontSee('Referensi penerbitan');
        $this->get(route('attendance.recap', $period))->assertOk()->assertSee('Cetak rekap disetujui');

        MonevActivity::where('user_id', $employee->id)->update(['activity_description' => 'Isi sudah berubah']);
        $this->get(route('attendance.recap-requests.print', $recap))->assertStatus(409);
        $this->post(route('attendance.recap-requests.store'), $period)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('recap_requests', ['id' => $recap->id, 'status' => 'pending', 'signer_id' => null]);
        $this->actingAs($supervisor)->post(route('attendance.recap-requests.review', $recap), ['decision' => 'approve'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('recap_requests', ['id' => $recap->id, 'reviewer_id' => $supervisor->id, 'signer_id' => $supervisor->id]);
        $this->get($qrUrl)->assertNotFound();
    }

    public function test_admin_can_remove_one_monev_activity_from_an_earlier_dashboard_date(): void
    {
        $this->prepareApprovalSchema();
        $employee = $this->account('user', 'Driver');
        $other = $this->account('user');
        $admin = $this->account('admin');
        $supervisor = $this->account('supervisor');
        $date = '2026-12-11';
        $dashboard = route('dashboard', ['date' => $date]);
        $photos = Storage::disk('employee-files');
        $photo = $photos->putFile('monev_activity_photos', UploadedFile::fake()->image('uji-coba.png'));
        // Simpan tanggal dengan format kolom DATE MySQL agar sama dengan data di produksi.
        $testId = DB::table('monev_activities')->insertGetId([
            'user_id' => $employee->id, 'date' => $date, 'time' => '08:00:00',
            'activity_description' => 'Kegiatan uji coba', 'photos' => json_encode([$photo], JSON_THROW_ON_ERROR),
        ]);
        $realId = DB::table('monev_activities')->insertGetId([
            'user_id' => $other->id, 'date' => $date, 'time' => '09:00:00', 'activity_description' => 'Kegiatan asli',
        ]);
        $delete = route('attendance.monev.destroy', $testId);

        $this->actingAs($supervisor)->get($dashboard)->assertOk()->assertSee('Kegiatan uji coba')->assertDontSee($delete);
        $this->delete($delete)->assertForbidden();

        $this->actingAs($admin)->withSession(['email_otp_verified' => $admin->emailOtpSessionKey()]);
        $this->get($dashboard)->assertOk()->assertSee($delete);
        $this->from($dashboard)->delete($delete)->assertRedirect($dashboard);

        $this->assertDatabaseMissing('monev_activities', ['id' => $testId]);
        $this->assertDatabaseHas('monev_activities', ['id' => $realId]);
        $this->assertModelExists($employee);
        $this->assertModelExists($other);
        $photos->assertMissing($photo);
    }

    public function test_admin_can_permanently_delete_only_the_confirmed_employee_and_their_data(): void
    {
        $this->prepareApprovalSchema();
        (require database_path('migrations/2026_12_02_000003_add_username_to_users_table.php'))->up();
        (require database_path('migrations/2019_12_14_000001_create_personal_access_tokens_table.php'))->up();
        $employee = $this->account('user', 'Driver');
        $employee->forceFill(['disabled_at' => now()])->save();
        $realEmployee = $this->account('user', 'Duta Layanan');
        $admin = $this->account('admin', 'Supervisor');
        $supervisor = $this->account('supervisor', 'Supervisor');
        $delete = route('admin.destroy-permanently', $employee->employee);
        $storage = Storage::disk('employee-files');
        $profilePhoto = 'users-image/akun-uji.png';
        $attendancePhoto = 'attendance_checkin/akun-uji.png';
        $leaveAttachment = 'leave_attachments/akun-uji.pdf';
        $monevPhoto = 'monev_activity_photos/akun-uji.png';
        $sharedPhoto = 'monev_activity_photos/foto-lama.png';
        $otherPhoto = 'users-image/pegawai-asli.png';
        foreach ([$profilePhoto, $attendancePhoto, $leaveAttachment, $monevPhoto, $sharedPhoto, $otherPhoto] as $path) {
            $storage->put($path, 'Berkas pengujian');
        }

        $employee->employee->update(['photo' => $profilePhoto]);
        $realEmployee->employee->update(['photo' => $otherPhoto]);
        $attendance = Attendance::create([
            'user_id' => $employee->id, 'date' => '2026-12-14', 'check_in_photo' => $attendancePhoto,
        ]);
        $realAttendance = Attendance::create([
            'user_id' => $realEmployee->id, 'date' => '2026-12-14', 'activity_photos' => [$sharedPhoto],
        ]);
        $monev = MonevActivity::create([
            'user_id' => $employee->id, 'date' => '2026-12-14', 'time' => '09:00:00',
            'activity_description' => 'Monev pengujian', 'photos' => [$monevPhoto, $sharedPhoto],
        ]);
        $leave = $this->createLeave($employee, '2026-12-15');
        $leave->update(['attachment' => $leaveAttachment]);
        $recap = RecapRequest::create(['user_id' => $employee->id, 'year' => 2026, 'month' => 12]);
        $token = $employee->createToken('pengujian')->accessToken;
        DB::table('password_reset_tokens')->insert(['email' => $employee->email, 'token' => 'token-pengujian']);

        $confirmation = ['username_confirmation' => $employee->username];
        $this->actingAs($supervisor)->delete($delete, $confirmation)->assertForbidden();
        $this->actingAs($admin)->withSession(['email_otp_verified' => $admin->emailOtpSessionKey()]);
        $this->get(route('admin.index'))->assertOk()
            ->assertSee(route('admin.destroy-permanently', $employee->employee, false))
            ->assertSee(route('admin.destroy-permanently', $supervisor->employee, false))
            ->assertDontSee(route('admin.destroy-permanently', $admin->employee, false));

        $this->delete(route('admin.destroy-permanently', $admin->employee), [
            'username_confirmation' => $admin->username,
        ])->assertForbidden();
        $this->deleteJson($delete, [
            'username_confirmation' => $realEmployee->username,
        ])->assertUnprocessable()->assertJsonValidationErrors('username_confirmation');
        $this->assertModelExists($employee);
        $storage->assertExists($profilePhoto);

        $this->delete($delete, $confirmation)->assertRedirect(route('admin.index'));

        foreach ([$employee, $employee->employee, $attendance, $monev, $leave, $recap, $token] as $deleted) {
            $this->assertModelMissing($deleted);
        }
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $employee->email]);
        $this->assertModelExists($realEmployee);
        $this->assertModelExists($realAttendance);
        $storage->assertMissing([$profilePhoto, $attendancePhoto, $leaveAttachment, $monevPhoto]);
        $storage->assertExists([$sharedPhoto, $otherPhoto]);
        $this->delete($delete, $confirmation)->assertNotFound();
    }

    public function test_admin_can_delete_monitor_accounts_and_another_admin_without_breaking_existing_documents(): void
    {
        $this->prepareApprovalSchema();
        (require database_path('migrations/2026_12_02_000003_add_username_to_users_table.php'))->up();
        (require database_path('migrations/2019_12_14_000001_create_personal_access_tokens_table.php'))->up();
        $admin = $this->account('admin', 'Supervisor');
        $otherAdmin = $this->account('admin');
        $supervisor = $this->account('supervisor', 'Supervisor');
        $monitor = $this->account('outsourcing', 'Supervisor');
        $employee = $this->account('user', 'Driver');
        $storage = Storage::disk('employee-files');
        $signature = 'supervisor-signatures/Pengujian.png';
        $unusedSignature = 'supervisor-signatures/BelumDipakai.png';
        $storage->put($signature, UploadedFile::fake()->image('ttd.png')->getContent());
        $storage->put($unusedSignature, UploadedFile::fake()->image('ttd-baru.png')->getContent());
        $supervisor->forceFill(['supervisor_signature_path' => $signature])->save();
        $otherAdmin->forceFill(['supervisor_signature_path' => $unusedSignature])->save();

        $legacyLeave = $this->createLeave($employee, '2026-12-16');
        $legacyLeave->update(['status' => 'approved', 'approver_id' => $otherAdmin->id]);
        $approval = [
            'status' => 'approved', 'signer_id' => $supervisor->id, 'signer_name' => $supervisor->name,
            'signer_signature_path' => $signature, 'signed_at' => now(),
        ];
        $signedLeave = $this->createLeave($employee, '2026-12-17');
        $signedLeave->update($approval);
        $recap = RecapRequest::create([
            ...$approval, 'user_id' => $employee->id, 'year' => 2026, 'month' => 12, 'reviewer_id' => $otherAdmin->id,
        ]);
        $leaveQr = URL::signedRoute('administration.signature', $signedLeave, absolute: false);
        $recapQr = URL::signedRoute('attendance.recap-requests.signature', [
            'id' => $recap->id, 'version' => $recap->signatureVersion(),
        ], absolute: false);

        $this->actingAs($admin)->withSession(['email_otp_verified' => $admin->emailOtpSessionKey()]);
        $otherAdminUrl = route('admin.accounts.destroy-permanently', $otherAdmin, false);
        $this->get(route('admin.index', ['search' => $otherAdmin->username]))->assertOk()
            ->assertSee('Akun tanpa profil pegawai')->assertSee($otherAdminUrl);
        $this->delete(route('admin.accounts.destroy-permanently', $admin), [
            'username_confirmation' => $admin->username,
        ])->assertForbidden();
        foreach ([$supervisor, $monitor] as $account) {
            $this->delete(route('admin.destroy-permanently', $account->employee), [
                'username_confirmation' => $account->username,
            ])->assertRedirect(route('admin.index'));
            $this->assertModelMissing($account);
        }
        $this->delete($otherAdminUrl, ['username_confirmation' => $otherAdmin->username])->assertRedirect(route('admin.index'));
        $this->assertModelMissing($otherAdmin);
        $this->assertModelExists($admin);
        $storage->assertExists($signature);
        $storage->assertMissing($unusedSignature);

        $this->actingAs($employee)->get(route('administration.print', $legacyLeave))->assertOk()
            ->assertSee($otherAdmin->name)->assertSee('Menyetujui, Atasan');
        $this->assertModelExists($employee);
        auth()->logout();
        $this->get($leaveQr)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($recapQr)->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_signed_qr_shows_supervisors_name_without_the_image(): void
    {
        $path = URL::signedRoute('report.verify', [
            'report' => 'recap', 'reference' => 'TES-PARAI', 'issued' => now()->toIso8601String(),
            'signed_by' => 'Supervisor QR',
        ], absolute: false);
        $this->get($path)->assertOk()->assertSee('Supervisor QR')->assertDontSee('data:image/', false);
        $this->get(str_replace('Supervisor%20QR', 'Nama%20Lain', $path))->assertForbidden();
    }

    public function test_review_bell_counts_pending_leaves_and_recap_requests(): void
    {
        $this->prepareApprovalSchema();
        $employee = $this->account('user');
        $supervisor = $this->account('supervisor');
        $admin = $this->account('admin');
        $notice = route('notifications.reviews');
        $period = ['year' => 2026, 'month' => 12];

        $this->getJson($notice)->assertUnauthorized();
        $this->actingAs($employee)->getJson($notice)->assertForbidden();
        $this->post(route('attendance.recap-requests.store'), $period)->assertSessionHasNoErrors();
        $this->post(route('attendance.recap-requests.store'), $period)->assertSessionHasNoErrors();
        $leave = $this->createLeave($employee, '2026-12-14');
        $recap = RecapRequest::firstOrFail();

        $this->actingAs($supervisor)->getJson($notice)->assertOk()
            ->assertExactJson(['leave_count' => 1, 'recap_count' => 1]);
        $this->get(route('attendance.recap-requests.index'))->assertOk()
            ->assertSee('data-notice-item="recap_count"', false)->assertSee('Pengajuan cetak rekap');
        $this->post(route('attendance.recap-requests.review', $recap), ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->actingAs($admin)->withSession(['email_otp_verified' => $admin->emailOtpSessionKey()])
            ->getJson($notice)->assertOk()->assertExactJson(['leave_count' => 1, 'recap_count' => 0]);
        $this->post(route('administration.reject', $leave), ['approver_note' => 'Penolakan untuk pengujian.'])->assertSessionHasNoErrors();
        $this->getJson($notice)->assertOk()->assertExactJson(['leave_count' => 0, 'recap_count' => 0]);
    }

    private function prepareApprovalSchema(): void
    {
        (require database_path('migrations/2026_12_15_000001_add_supervisor_signatures_and_recap_requests.php'))->up();
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('disabled_at')->nullable();
        });
    }

    private function uploadSignature(User $supervisor, int $width): string
    {
        $profile = $supervisor->employee->id;
        $this->put(route('admin.update', $profile), [
            'name' => $supervisor->name,
            'photo' => UploadedFile::fake()->image('foto-profil.png'),
            'signature' => UploadedFile::fake()->image('tanda-tangan.png', $width, 10),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.index'));
        Storage::disk('employee-files')->assertExists($supervisor->employee->fresh()->photo);

        return $supervisor->fresh()->supervisor_signature_path;
    }

    private function createLeave(User $employee, string $date): Administration
    {
        return Administration::create([
            'user_id' => $employee->id, 'leave_category' => 'cuti_tahunan',
            'start_date' => $date, 'end_date' => $date, 'lama_hari_cuti' => 1, 'status' => 'pending',
            'description' => 'Pengajuan cuti tahunan untuk pengujian.',
            'bring_laptop' => false, 'contacted' => true,
        ]);
    }

    private function completeWorkday(string $date, string $monevEnd, string $checkout): void
    {
        $this->at("{$date} {$monevEnd}:00");
        for ($activity = 1; $activity <= 5; $activity++) {
            $this->postJson(route('attendance.monev.store'), ['activity_description' => "Kegiatan pegawai {$activity}"])->assertOk();
        }
        $this->at("{$date} {$monevEnd}:01");
        $this->postJson(route('attendance.monev.store'), ['activity_description' => 'Di luar jam pengisian'])->assertUnprocessable();
        $this->assertSame(5, MonevActivity::whereDate('date', $date)->count());

        $this->travelTo(Carbon::parse("{$date} {$checkout}", WorkCalendar::TIMEZONE)->subSecond());
        $this->postJson(route('attendance.checkout'), $this->photo())->assertUnprocessable();
        $this->at("{$date} {$checkout}:00");
        $this->postJson(route('attendance.checkout'), $this->photo())->assertOk();
        $this->assertSame("{$checkout}:00", Attendance::whereDate('date', $date)->value('check_out_time'));
    }

    private function at(string $dateAndTime): void
    {
        $this->travelTo(Carbon::parse($dateAndTime, WorkCalendar::TIMEZONE));
    }

    private function account(string $role, ?string $division = null): User
    {
        $user = User::factory()->create(['role' => $role]);
        if ($division !== null) {
            $roleId = DB::table('roles')->insertGetId(['name' => $division]);
            DB::table('employees')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
        }

        return $user;
    }

    private function photo(): array
    {
        $office = OfficeSetting::getActive();

        return [
            'attendance_date' => now(WorkCalendar::TIMEZONE)->toDateString(),
            'latitude' => $office->latitude,
            'longitude' => $office->longitude,
            'photo' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a/NgAAAAASUVORK5CYII=',
        ];
    }
}
