<?php

namespace App\Services;

use RuntimeException;

/** Why an offer could not be accepted: a reason key and the HTTP status to answer with. */
class OfferAcceptanceException extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly int $status)
    {
        parent::__construct($reason);
    }

    /** A message for the patient, in the current language. */
    public function userMessage(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this->reason) {
            'not_yours' => $ar ? 'هذا العرض لا يخص طلباتك.' : 'This offer is not on one of your requests.',
            'not_pending' => $ar ? 'لا يمكن قبول هذا العرض لأنه لم يعد متاحًا.' : 'This offer is no longer available to accept.',
            'provider_inactive' => $ar ? 'هذه الصيدلية متوقفة عن العمل حاليًا. اختر عرضًا آخر.' : 'This pharmacy is not working at the moment. Please choose another offer.',
            'already_accepted' => $ar ? 'تم قبول عرض آخر على هذا الطلب بالفعل.' : 'Another offer on this request was already accepted.',
            default => $ar ? 'تعذر قبول العرض.' : 'The offer could not be accepted.',
        };
    }
}
