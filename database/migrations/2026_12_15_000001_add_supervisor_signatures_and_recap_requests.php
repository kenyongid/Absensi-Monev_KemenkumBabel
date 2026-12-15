<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('supervisor_signature_path')->nullable();
        });
        Schema::table('administrations', function (Blueprint $table) {
            $table->unsignedBigInteger('signer_id')->nullable();
            $table->string('signer_name')->nullable();
            $table->string('signer_signature_path')->nullable();
            $table->timestamp('signed_at')->nullable();
        });
        Schema::create('recap_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('status', 12)->default('pending')->index();
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->string('review_note')->nullable();
            $table->unsignedBigInteger('signer_id')->nullable();
            $table->string('signer_name')->nullable();
            $table->string('signer_signature_path')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->char('content_hash', 64)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recap_requests');
        Schema::table('administrations', function (Blueprint $table) {
            $table->dropColumn(['signer_id', 'signer_name', 'signer_signature_path', 'signed_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('supervisor_signature_path');
        });
    }
};
