<?php

namespace App\Notifications;

use App\Models\Offer;

/**
 * Tells a pharmacy / lab that its offer was not chosen, so it can stop holding
 * stock for that patient. Sent in two cases:
 *   - REASON_OTHER_CHOSEN: the patient accepted another provider's offer on the
 *     same request (every other pending offer is closed — see OfferAcceptance);
 *   - REASON_DECLINED: the patient declined this offer directly.
 *
 * The winning provider and price are never revealed. Push + in-app only.
 */
class OfferNotChosenNotification extends BaseNotification
{
    public const REASON_OTHER_CHOSEN = 'other_offer_chosen';
    public const REASON_DECLINED = 'declined_by_patient';

    protected bool $sendPush = true;
    protected bool $sendMail = false;

    public function __construct(
        public Offer $offer,
        public string $reason = self::REASON_OTHER_CHOSEN,
    ) {
    }

    private function isMedicine(): bool
    {
        return $this->offer->laboratory_id === null;
    }

    protected function getTitleAr(): string
    {
        return 'لم يتم اختيار عرضك';
    }

    protected function getTitleEn(): string
    {
        return 'Your offer was not chosen';
    }

    protected function getMessageAr(): string
    {
        $req = '#'.$this->offer->client_request_id;

        return $this->reason === self::REASON_DECLINED
            ? "اعتذر المريض عن عرضك على الطلب {$req}."
            : "اختار المريض عرضاً آخر للطلب {$req}، وتم إغلاق عرضك.";
    }

    protected function getMessageEn(): string
    {
        $req = '#'.$this->offer->client_request_id;

        return $this->reason === self::REASON_DECLINED
            ? "The patient declined your offer on request {$req}."
            : "The patient chose another offer for request {$req}. Your offer has been closed.";
    }

    protected function getUrl(): ?string
    {
        try {
            return $this->isMedicine()
                ? route('pharmacies.offers.index')
                : route('laboratories.offers.index');
        } catch (\Exception $e) {
            return null;
        }
    }

    private function payload(): array
    {
        return [
            'type' => 'offer_not_chosen',
            'reason' => $this->reason,
            'offer_id' => $this->offer->id,
            'request_id' => $this->offer->client_request_id,
            'request_type' => $this->offer->request_type,
        ];
    }

    protected function getFcmData(): array
    {
        return $this->payload() + ['action' => 'view_offers'];
    }

    protected function getNotificationData(): array
    {
        return $this->payload();
    }
}
