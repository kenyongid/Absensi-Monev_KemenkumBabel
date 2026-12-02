<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outsourcing_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('outsourcing_company_id')->nullable()
                ->constrained('outsourcing_companies')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('outsourcing_company_id');
        });
        Schema::dropIfExists('outsourcing_companies');
    }
};
