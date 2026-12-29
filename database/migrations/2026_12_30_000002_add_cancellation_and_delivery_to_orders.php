<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('cancelled_by', 20)->nullable()->after('status'); // client | pharmacy
            $table->string('cancel_reason', 500)->nullable()->after('cancelled_by');
            $table->foreignId('delivery_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('delivery_assigned_at')->nullable();
            // Cash the delivery person took from the patient, then handed to the pharmacy.
            $table->timestamp('cash_collected_at')->nullable();
            $table->timestamp('cash_settled_at')->nullable();
            // A lab order has no pharmacy, and a lab line has no medicine. The code has
            // always written null here; databases built from the migrations refused it.
            $table->unsignedBigInteger('pharmacy_id')->nullable()->change();
        });
        Schema::table('order_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('medicine_id')->nullable()->change();
        });
        Schema::table('offers', function (Blueprint $table) {
            // null = the lab offers no home visit; 0 = a free one.
            $table->decimal('visit_price', 10, 2)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        // The nullable columns stay: rows written since may hold nulls.
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_user_id');
            $table->dropColumn(['cancelled_by', 'cancel_reason', 'delivery_assigned_at', 'cash_collected_at', 'cash_settled_at']);
        });
    }
};
