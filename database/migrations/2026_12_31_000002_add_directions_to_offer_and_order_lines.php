<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** How to take each medicine, written by the pharmacy in its offer and copied to the order. */
return new class extends Migration
{
    private array $columns = ['dose', 'frequency', 'duration', 'start_after_days', 'advice', 'conflicts'];

    public function up(): void
    {
        foreach (['offer_lines', 'order_lines'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('dose', 100)->nullable();
                $table->string('frequency', 100)->nullable();
                $table->string('duration', 100)->nullable();
                $table->unsignedSmallInteger('start_after_days')->nullable(); // 0 = now; null = not said
                $table->string('advice', 500)->nullable();
                $table->string('conflicts', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['offer_lines', 'order_lines'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn($this->columns));
        }
    }
};
