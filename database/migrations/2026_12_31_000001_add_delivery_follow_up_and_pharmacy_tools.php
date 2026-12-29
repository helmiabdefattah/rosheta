<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('ready_at')->nullable();
            $table->string('delivery_problem', 500)->nullable(); // why the patient did not get it
            // One reminder each: nobody took the order / the cash is still out.
            $table->timestamp('delivery_reminded_at')->nullable();
            $table->timestamp('cash_reminded_at')->nullable();
        });
        Schema::table('offers', function (Blueprint $table) {
            $table->string('note', 500)->nullable();
            $table->unsignedInteger('delivery_minutes')->nullable();
        });
        Schema::table('client_requests', function (Blueprint $table) {
            $table->timestamp('offers_reminded_at')->nullable();
        });
        Schema::table('users', function (Blueprint $table) {
            // Delivery people only: the city they work in; null = everywhere.
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
        });
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->timestamp('paused_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['ready_at', 'delivery_problem', 'delivery_reminded_at', 'cash_reminded_at']));
        Schema::table('offers', fn (Blueprint $table) => $table->dropColumn(['note', 'delivery_minutes']));
        Schema::table('client_requests', fn (Blueprint $table) => $table->dropColumn('offers_reminded_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('city_id'));
        Schema::table('pharmacies', fn (Blueprint $table) => $table->dropColumn('paused_at'));
    }
};
