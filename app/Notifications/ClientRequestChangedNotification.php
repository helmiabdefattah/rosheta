<?php

namespace App\Notifications;

use App\Models\ClientRequest;
use App\Models\Offer;

/**
 * Tells a provider that the patient edited or deleted the request: about its open
 * offer, or, given the request itself, before it has offered. Holds plain ids: after a delete the records are gone.
 */
class ClientRequestChangedNotification extends BaseNotification
{
    protected bool $sendPush = true;
    protected bool $sendMail = false;

    public int $requestId;
    public bool $isLab;
    public bool $hasOffer;

    public function __construct(Offer|ClientRequest $about, public bool $deleted = false)
    {
        $this->hasOffer = $about instanceof Offer;
        $this->requestId = $this->hasOffer ? $about->client_request_id : $about->id;
        $this->isLab = $this->hasOffer ? $about->laboratory_id !== null : $about->type !== 'medicine';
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
        if (! $this->hasOffer) {
            return "عدّل المريض الطلب #{$this->requestId}. راجع آخر نسخة منه قبل إرسال عرضك.";
        }

        return $this->deleted
            ? "حذف المريض الطلب #{$this->requestId} وتم إغلاق عرضك."
            : "عدّل المريض بيانات الطلب #{$this->requestId} بعد عرضك. راجع العنوان والملاحظات، واسحب العرض إن لم يعد مناسبًا.";
    }

    protected function getMessageEn(): string
    {
        if (! $this->hasOffer) {
            return "The patient changed request #{$this->requestId}. Check the latest version before you send your offer.";
        }

        return $this->deleted
            ? "The patient deleted request #{$this->requestId}. Your offer has been closed."
            : "The patient changed request #{$this->requestId} after your offer. Check the address and notes, and withdraw the offer if it no longer fits.";
    }

    protected function getUrl(): ?string
    {
        return route(($this->isLab ? 'laboratories.' : 'pharmacies.').($this->hasOffer ? 'offers.index' : 'requests.index'));
    }

    protected function getNotificationData(): array
    {
        return ['type' => $this->deleted ? 'request_deleted' : 'request_changed', 'request_id' => $this->requestId];
    }

    protected function getFcmData(): array
    {
        return $this->getNotificationData() + ['action' => $this->hasOffer ? 'view_offers' : 'view_requests'];
    }
}
