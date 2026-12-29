<?php

namespace App\Notifications;

use App\Models\ClientRequest;

/** Tells the patient an unanswered medicine request was closed, and how to send it again. */
class RequestExpiredNotification extends BaseNotification
{
    protected bool $sendPush = true;

    public function __construct(public ClientRequest $clientRequest)
    {
    }

    protected function getTitleAr(): string
    {
        return 'انتهت مدة طلبك';
    }

    protected function getTitleEn(): string
    {
        return 'Your request expired';
    }

    protected function getMessageAr(): string
    {
        return "أُغلق طلب الأدوية #{$this->clientRequest->id} لمرور وقت طويل عليه. يمكنك إرساله مرة أخرى بضغطة واحدة.";
    }

    protected function getMessageEn(): string
    {
        return "Medicine request #{$this->clientRequest->id} was closed because it was open too long. You can send it again with one tap.";
    }

    protected function getUrl(): ?string
    {
        return route('client.requests.pharmacy-lab.show', $this->clientRequest);
    }

    protected function getNotificationData(): array
    {
        return ['type' => 'request_expired', 'request_id' => $this->clientRequest->id];
    }

    protected function getFcmData(): array
    {
        return $this->getNotificationData() + ['action' => 'view_request'];
    }
}
