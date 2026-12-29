<?php

namespace App\Notifications;

use App\Models\ClientRequest;

/** One reminder to the patient that pharmacies answered and are waiting. */
class OffersWaitingNotification extends BaseNotification
{
    protected bool $sendPush = true;
    protected bool $sendMail = false;

    public function __construct(public ClientRequest $clientRequest, public int $offers)
    {
    }

    protected function getTitleAr(): string
    {
        return 'عروض بانتظار ردك';
    }

    protected function getTitleEn(): string
    {
        return 'Offers are waiting for you';
    }

    protected function getMessageAr(): string
    {
        return "عدد العروض على طلب الأدوية #{$this->clientRequest->id}: {$this->offers}. اختر الأنسب ليبدأ التحضير.";
    }

    protected function getMessageEn(): string
    {
        return "Offers on medicine request #{$this->clientRequest->id}: {$this->offers}. Choose one so it can be prepared.";
    }

    protected function getUrl(): ?string
    {
        return route('client.offers.index');
    }

    protected function getNotificationData(): array
    {
        return ['type' => 'offers_waiting', 'request_id' => $this->clientRequest->id];
    }

    protected function getFcmData(): array
    {
        return $this->getNotificationData() + ['action' => 'view_offers'];
    }
}
