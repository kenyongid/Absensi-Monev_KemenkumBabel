<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_commemorations', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('name', 150);
            $table->boolean('repeats_yearly')->default(false);
            $table->unique(['date', 'name', 'repeats_yearly']);
        });

        $annual = [
            '05-02' => 'Hari Pendidikan Nasional',
            '05-20' => 'Hari Kebangkitan Nasional',
            '06-01' => 'Hari Lahir Pancasila',
            '08-01' => 'Hari Jadi Kota Koba',
            '08-17' => 'Hari Kemerdekaan Republik Indonesia',
            '08-19' => 'Hari Pengayoman Kementerian Hukum',
            '09-07' => 'Hari Jadi Kota Mentok',
            '10-01' => 'Hari Kesaktian Pancasila',
            '10-25' => 'Hari Jadi Kota Toboali',
            '10-28' => 'Hari Sumpah Pemuda',
            '11-10' => 'Hari Pahlawan',
            '11-21' => 'Hari Jadi Provinsi Kepulauan Bangka Belitung',
            '11-29' => 'HUT KORPRI',
            '12-22' => 'Hari Ibu',
        ];
        foreach ($annual as $monthDay => $name) {
            DB::table('attendance_commemorations')->insert([
                'date' => '2026-' . $monthDay,
                'name' => $name,
                'repeats_yearly' => true,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_commemorations');
    }
};
