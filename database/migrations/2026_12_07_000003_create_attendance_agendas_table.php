<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_agendas', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->string('title', 150);
            $table->text('note');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_agendas');
    }
};
