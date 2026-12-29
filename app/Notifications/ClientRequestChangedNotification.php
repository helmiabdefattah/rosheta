<?php

namespace App\Notifications;

use App\Models\Offer;

/**
 * Tells a provider with an open offer that the patient edited or deleted the
 * request. Holds plain ids: after a delete the records are gone.
 */
class ClientRequestChangedNotification extends BaseNotification
{
    protected bool $sendPush = true;
    protected bool $sendMail = false;

    public int $requestId;
    public bool $isLab;

    public function __construct(Offer $offer, public bool $deleted = false)
    {
        $this->requestId = $offer->client_request_id;
        $this->isLab = $offer->laboratory_id !== null;
    }

    protected function getTitleAr(): string
    {
        return $this->deleted ? 'حذف المريض الطلب' : 'عدّل المريض الطلب';
    }

    protected function getTitleEn(): string
    {
        return $this->deleted ? 'Request deleted' : 'Request changed';
    }

    protected function getMessageAr(): string
    {
        return $this->deleted
            ? "حذف المريض الطلب #{$this->requestId} وتم إغلاق عرضك."
            : "عدّل المريض بيانات الطلب #{$this->requestId} بعد عرضك. راجع العنوان والملاحظات، واسحب العرض إن لم يعد مناسبًا.";
    }

    protected function getMessageEn(): string
    {
        return $this->deleted
            ? "The patient deleted request #{$this->requestId}. Your offer has been closed."
            : "The patient changed request #{$this->requestId} after your offer. Check the address and notes, and withdraw the offer if it no longer fits.";
    }

    protected function getUrl(): ?string
    {
        return $this->isLab ? route('laboratories.offers.index') : route('pharmacies.offers.index');
    }

    protected function getNotificationData(): array
    {
        return ['type' => $this->deleted ? 'request_deleted' : 'request_changed', 'request_id' => $this->requestId];
    }

    protected function getFcmData(): array
    {
        return $this->getNotificationData() + ['action' => 'view_offers'];
    }
}
