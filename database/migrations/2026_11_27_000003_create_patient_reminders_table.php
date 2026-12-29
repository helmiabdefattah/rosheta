<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reminders a doctor schedules for a patient ("start the vitamins next month"),
 * delivered through the app (push + in-app notification) at send_at.
 *
 * Sent immediately when send_at is now or past; otherwise picked up by the
 * clinic:send-patient-reminders scheduled command. sent_at marks delivery,
 * cancelled_at a reminder the doctor withdrew before it went out. Both
 * languages are kept so the patient reads it in her own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_reminders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('clinic_id')->nullable()->constrained()->nullOnDelete();

            $table->string('category', 32)->default('custom');
            $table->text('message_ar');
            $table->text('message_en');
            $table->dateTime('send_at');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            // The scheduler's question: what is due and still pending?
            $table->index(['sent_at', 'cancelled_at', 'send_at']);
            $table->index('client_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_reminders');
    }
};
