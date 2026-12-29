<?php

namespace App\Notifications;

/**
 * A reminder the doctor scheduled for the patient ("start the vitamins next
 * month"). Bilingual, delivered as an FCM push and kept in the in-app inbox.
 */
class PatientReminderNotification extends BaseNotification
{
    protected bool $sendPush = true;
    protected bool $storeInDatabase = true;

    public function __construct(
        public string $titleAr,
        public string $titleEn,
        public string $messageAr,
        public string $messageEn,
        public ?string $clinicName = null,
        public ?string $doctorName = null,
    ) {
    }

    protected function getTitleAr(): string
    {
        return $this->titleAr;
    }

    protected function getTitleEn(): string
    {
        return $this->titleEn;
    }

    protected function getMessageAr(): string
    {
        return $this->messageAr;
    }

    protected function getMessageEn(): string
    {
        return $this->messageEn;
    }

    protected function getFcmData(): array
    {
        return [
            'type' => 'patient_reminder',
            'clinic_name' => (string) $this->clinicName,
            'doctor_name' => (string) $this->doctorName,
        ];
    }

    protected function getNotificationData(): array
    {
        return [
            'type' => 'patient_reminder',
            'clinic_name' => $this->clinicName,
            'doctor_name' => $this->doctorName,
        ];
    }
}
