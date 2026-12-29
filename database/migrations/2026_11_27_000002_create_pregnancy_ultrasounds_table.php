<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The findings of each obstetric ultrasound, as structured measurements so they
 * can be compared scan to scan: crown-rump length, head (BPD, HC), abdomen (AC),
 * femur (FL), nuchal translucency, estimated fetal weight, amniotic fluid,
 * placenta, presentation, cervical length and the doctor's impression.
 *
 * Anchored to the patient (a pregnancy has many scans, not one per visit).
 * ga_days is the age by dates on the scan day; ga_by_scan_days the age the scan
 * itself suggests (typed by the doctor, or estimated from the biometry).
 * Lengths are in millimetres, as scan reports give them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pregnancy_ultrasounds', function (Blueprint $table) {
            $table->id();

            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();

            $table->date('scan_date');
            $table->string('scan_type', 16)->nullable();
            $table->unsignedSmallInteger('ga_days')->nullable();
            $table->unsignedSmallInteger('ga_by_scan_days')->nullable();

            $table->unsignedTinyInteger('fetus_count')->nullable();
            $table->unsignedSmallInteger('fetal_heart_rate')->nullable();
            $table->decimal('crl_mm', 5, 1)->nullable();
            $table->decimal('bpd_mm', 5, 1)->nullable();
            $table->decimal('hc_mm', 5, 1)->nullable();
            $table->decimal('ac_mm', 5, 1)->nullable();
            $table->decimal('fl_mm', 5, 1)->nullable();
            $table->decimal('nt_mm', 4, 2)->nullable();
            $table->unsignedInteger('efw_g')->nullable();
            $table->decimal('afi_cm', 4, 1)->nullable();
            $table->string('placenta_location', 40)->nullable();
            $table->string('placenta_grade', 10)->nullable();
            $table->string('presentation', 40)->nullable();
            $table->string('fetal_sex', 10)->nullable();
            $table->decimal('cervical_length_mm', 4, 1)->nullable();
            $table->text('findings')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'scan_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pregnancy_ultrasounds');
    }
};
