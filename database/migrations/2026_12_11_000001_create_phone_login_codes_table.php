<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-time codes for signing in (or signing up) with just a phone number.
 * Only a hash of the code is kept; attempts burns a code after too many wrong
 * guesses; consumed_at marks a code used or superseded by a newer one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phone_login_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['phone', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_login_codes');
    }
};
