<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'disabled_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('disabled_at')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'access_version')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('access_version', 40)->nullable();
            });
        }
        if (!Schema::hasTable('outsourcing_placements')) {
            Schema::create('outsourcing_placements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('outsourcing_company_id')->constrained()->cascadeOnDelete();
                $table->date('starts_on');
                $table->date('ends_before')->nullable();
            });
        }
        if (!Schema::hasIndex('outsourcing_placements', 'placements_company_user_start')) {
            Schema::table('outsourcing_placements', function (Blueprint $table) {
                $table->index(['outsourcing_company_id', 'user_id', 'starts_on'], 'placements_company_user_start');
            });
        }
        $start = now('Asia/Jakarta')->addDay()->toDateString();
        DB::table('employees')->whereNotNull('outsourcing_company_id')->whereNotNull('user_id')
            ->whereIn('user_id', DB::table('users')->where('role', 'user')->select('id'))
            ->whereNotIn('user_id', DB::table('outsourcing_placements')->select('user_id'))
            ->select('id', 'user_id', 'outsourcing_company_id')->chunkById(200, function ($employees) use ($start) {
                DB::table('outsourcing_placements')->insert($employees->map(fn ($employee) => [
                    'user_id' => $employee->user_id, 'outsourcing_company_id' => $employee->outsourcing_company_id,
                    'starts_on' => $start,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('outsourcing_placements');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['disabled_at', 'access_version']);
        });
    }
};
