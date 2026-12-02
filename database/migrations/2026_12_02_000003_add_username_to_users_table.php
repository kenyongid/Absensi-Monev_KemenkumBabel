<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique();
        });

        DB::table('users')->select('id', 'email')->whereNull('username')->chunkById(200, function ($accounts) {
            foreach ($accounts as $account) {
                DB::table('users')->where('id', $account->id)
                    ->update(['username' => User::availableUsername($account->email)]);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
