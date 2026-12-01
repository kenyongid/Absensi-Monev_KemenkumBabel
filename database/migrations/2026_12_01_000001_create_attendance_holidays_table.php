<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_holidays', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->string('name');
        });

        // Daftar libur nasional dari SKB Tiga Menteri tahun 2026 dan 2027.
        $holidays = [
            '2026-01-01' => 'Tahun Baru Masehi',
            '2026-01-16' => 'Isra Mikraj',
            '2026-02-17' => 'Tahun Baru Imlek',
            '2026-03-19' => 'Nyepi',
            '2026-03-21' => 'Idulfitri',
            '2026-03-22' => 'Idulfitri',
            '2026-04-03' => 'Jumat Agung',
            '2026-04-05' => 'Paskah',
            '2026-05-01' => 'Hari Buruh',
            '2026-05-14' => 'Kenaikan Yesus Kristus',
            '2026-05-27' => 'Iduladha',
            '2026-05-31' => 'Waisak',
            '2026-06-01' => 'Hari Lahir Pancasila',
            '2026-06-16' => 'Tahun Baru Islam',
            '2026-08-17' => 'Hari Kemerdekaan RI',
            '2026-08-25' => 'Maulid Nabi Muhammad',
            '2026-12-25' => 'Natal',
            '2027-01-01' => 'Tahun Baru Masehi',
            '2027-01-05' => 'Isra Mikraj',
            '2027-02-06' => 'Tahun Baru Imlek',
            '2027-03-08' => 'Nyepi',
            '2027-03-10' => 'Idulfitri',
            '2027-03-11' => 'Idulfitri',
            '2027-03-26' => 'Jumat Agung',
            '2027-03-28' => 'Paskah',
            '2027-05-01' => 'Hari Buruh',
            '2027-05-06' => 'Kenaikan Yesus Kristus',
            '2027-05-17' => 'Iduladha',
            '2027-05-20' => 'Waisak',
            '2027-06-01' => 'Hari Lahir Pancasila',
            '2027-06-06' => 'Tahun Baru Islam',
            '2027-08-15' => 'Maulid Nabi Muhammad',
            '2027-08-17' => 'Hari Kemerdekaan RI',
            '2027-12-25' => 'Natal',
            '2027-12-26' => 'Isra Mikraj',
        ];

        DB::table('attendance_holidays')->insert(
            collect($holidays)->map(fn ($name, $date) => ['date' => $date, 'name' => $name])->values()->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_holidays');
    }
};
