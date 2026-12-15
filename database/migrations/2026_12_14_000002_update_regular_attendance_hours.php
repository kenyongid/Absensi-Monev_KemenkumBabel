<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('office_settings')->update([
            'check_in_start' => '06:30:00',
            'check_in_end' => '07:30:00',
            'check_out_start' => '16:30:00',
        ]);
    }

    public function down(): void
    {
        // Jam sebelumnya bisa berbeda per instalasi dan tidak dapat dipulihkan dengan nilai default.
    }
};
