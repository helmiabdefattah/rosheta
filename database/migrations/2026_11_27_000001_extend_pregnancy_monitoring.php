<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * More of what an obstetrician records across a pregnancy.
 *
 * pregnancy_records (the pregnancy itself):
 *   - cycle_length_days corrects LMP dating for cycles other than 28 days;
 *   - conception (natural / IVF / ...), obstetric history (abortions, living
 *     children, previous caesareans), height and pre-pregnancy weight (BMI),
 *     risk factors;
 *   - notify_monthly / last_month_notified drive the automatic "new month of
 *     pregnancy" notification to the patient;
 *   - outcome / ended_at close the follow-up (and stop the notifications).
 *
 * pregnancy_visits (each antenatal visit): urine protein & glucose, haemoglobin,
 * oedema, fetal movements and the patient's complaints.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pregnancy_records', function (Blueprint $table) {
            $table->unsignedTinyInteger('cycle_length_days')->nullable()->after('lmp_date');
            $table->string('conception', 16)->nullable()->after('ga_days');
            $table->unsignedSmallInteger('abortions')->nullable()->after('para');
            $table->unsignedSmallInteger('living_children')->nullable()->after('abortions');
            $table->unsignedSmallInteger('previous_cesareans')->nullable()->after('living_children');
            $table->decimal('height_cm', 5, 1)->nullable()->after('previous_cesareans');
            $table->decimal('pre_pregnancy_weight_kg', 5, 2)->nullable()->after('height_cm');
            $table->text('risk_factors')->nullable()->after('blood_group');
            $table->boolean('notify_monthly')->default(true)->after('notes');
            $table->unsignedTinyInteger('last_month_notified')->nullable()->after('notify_monthly');
            $table->string('outcome', 16)->nullable()->after('is_active');
            $table->date('ended_at')->nullable()->after('outcome');
        });

        Schema::table('pregnancy_visits', function (Blueprint $table) {
            $table->string('urine_protein', 12)->nullable()->after('blood_pressure');
            $table->string('urine_glucose', 12)->nullable()->after('urine_protein');
            $table->decimal('hemoglobin', 4, 1)->nullable()->after('urine_glucose');
            $table->string('edema', 20)->nullable()->after('hemoglobin');
            $table->string('fetal_movements', 20)->nullable()->after('fetus_count');
            $table->text('complaints')->nullable()->after('fetal_movements');
        });
    }

    public function down(): void
    {
        Schema::table('pregnancy_visits', function (Blueprint $table) {
            $table->dropColumn(['urine_protein', 'urine_glucose', 'hemoglobin', 'edema', 'fetal_movements', 'complaints']);
        });

        Schema::table('pregnancy_records', function (Blueprint $table) {
            $table->dropColumn([
                'cycle_length_days', 'conception', 'abortions', 'living_children', 'previous_cesareans',
                'height_cm', 'pre_pregnancy_weight_kg', 'risk_factors', 'notify_monthly',
                'last_month_notified', 'outcome', 'ended_at',
            ]);
        });
    }
};
