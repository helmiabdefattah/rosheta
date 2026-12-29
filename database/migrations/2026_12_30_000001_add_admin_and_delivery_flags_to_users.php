<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admins used to be "any user with no provider attached", so deleting a pharmacy
 * or detaching its owner silently turned them into an admin. Admin is now a flag.
 * Everyone who counts as an admin today keeps access. is_delivery marks the
 * delivery people who carry pharmacy orders to patients.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('is_active');
            $table->boolean('is_delivery')->default(false)->after('is_admin');
        });

        DB::table('users')
            ->whereNull('laboratory_id')
            ->whereNull('pharmacy_id')
            ->whereNull('nurse_id')
            ->whereNull('charitable_organization_id')
            ->whereNull('doctor_id')
            ->whereNotIn('id', DB::table('doctors')->whereNotNull('user_id')->select('user_id'))
            ->whereNotIn('id', DB::table('clinics')->whereNotNull('user_id')->select('user_id'))
            ->whereNotIn('id', DB::table('nurses')->whereNotNull('user_id')->select('user_id'))
            ->update(['is_admin' => true]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_admin', 'is_delivery']));
    }
};
