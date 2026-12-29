<?php

namespace App\Notifications;

use App\Models\Order;

/**
 * Everything pharmacies and delivery people tell each other about an order.
 * Never holds the patient's phone or street: an available order goes to every
 * delivery person, and only the one who takes it may see those.
 */
class DeliveryUpdateNotification extends BaseNotification
{
    public const AVAILABLE = 'available'; // to every delivery person
    public const ASSIGNED = 'assigned';   // to the pharmacy
    public const RELEASED = 'released';   // to the pharmacy and the person released
    public const DELIVERED = 'delivered'; // to the pharmacy
    public const SETTLED = 'settled';     // to the delivery person
    public const CANCELLED = 'cancelled'; // to the delivery person
    public const READY = 'ready';         // to the delivery person
    public const PAYMENT = 'payment';     // to the delivery person
    public const CASH_DUE = 'cash_due';   // to the delivery person
    public const PROBLEM = 'problem';     // to the pharmacy
    public const UNTAKEN = 'untaken';     // to the pharmacy

    protected bool $sendPush = true;
    protected bool $sendMail = false;

    public function __construct(public Order $order, public string $event)
    {
    }

    private function toCourier(): bool
    {
        return in_array($this->event, [self::AVAILABLE, self::SETTLED, self::CANCELLED, self::READY, self::PAYMENT, self::CASH_DUE], true);
    }

    protected function getTitleAr(): string
    {
        return [
            self::AVAILABLE => 'طلب جديد للتوصيل',
            self::ASSIGNED => 'مندوب في الطريق إليك',
            self::RELEASED => 'الطلب عاد لقائمة التوصيل',
            self::DELIVERED => 'تم توصيل الطلب',
            self::SETTLED => 'استلمت الصيدلية المبلغ',
            self::CANCELLED => 'أُلغي طلب التوصيل',
            self::READY => 'الطلب جاهز للاستلام',
            self::PAYMENT => $this->order->payed ? 'الطلب مدفوع' : 'حصّل ثمن الطلب',
            self::CASH_DUE => 'مبلغ لم يُسلَّم للصيدلية',
            self::PROBLEM => 'تعذّر توصيل طلب',
            self::UNTAKEN => 'لم يستلم أي مندوب الطلب',
        ][$this->event];
    }

    protected function getTitleEn(): string
    {
        return [
            self::AVAILABLE => 'New order to deliver',
            self::ASSIGNED => 'Delivery person on the way',
            self::RELEASED => 'Order is back in the delivery list',
            self::DELIVERED => 'Order delivered',
            self::SETTLED => 'Pharmacy received the cash',
            self::CANCELLED => 'Delivery cancelled',
            self::READY => 'Order ready to collect',
            self::PAYMENT => $this->order->payed ? 'Order already paid' : 'Collect the payment',
            self::CASH_DUE => 'Cash not handed over yet',
            self::PROBLEM => 'Delivery failed',
            self::UNTAKEN => 'Nobody took the order yet',
        ][$this->event];
    }

    protected function getMessageAr(): string
    {
        [$id, $pharmacy, $courier, $total, $area] = $this->facts();

        return [
            self::AVAILABLE => "الطلب #{$id} من {$pharmacy}".($area ? " إلى {$area}" : '').'. كن أول من يستلمه.',
            self::ASSIGNED => "{$courier} سيستلم الطلب #{$id} من الصيدلية.",
            self::RELEASED => "لم يعد هناك مندوب للطلب #{$id}، وهو متاح للمندوبين مرة أخرى.",
            self::DELIVERED => "سلّم {$courier} الطلب #{$id}".($this->order->cashIsOutstanding() ? "، وسيسلّمك {$total} جنيه." : '.'),
            self::SETTLED => "أكدت {$pharmacy} استلام {$total} جنيه عن الطلب #{$id}.",
            self::CANCELLED => "أُلغي الطلب #{$id} من {$pharmacy}. إن كانت الأدوية معك فأعدها إلى الصيدلية.",
            self::READY => "الطلب #{$id} جاهز في {$pharmacy}. يمكنك استلامه الآن.",
            self::PAYMENT => $this->order->payed
                ? "دفع المريض ثمن الطلب #{$id} للصيدلية. لا تحصّل منه شيئًا."
                : "الطلب #{$id} غير مدفوع. حصّل {$total} جنيه عند التسليم.",
            self::CASH_DUE => "ما زال معك {$total} جنيه عن الطلب #{$id}. سلّمها إلى {$pharmacy}.",
            self::PROBLEM => "لم يتمكن {$courier} من توصيل الطلب #{$id}: {$this->order->delivery_problem}",
            self::UNTAKEN => "الطلب #{$id} بلا مندوب حتى الآن. ذكّرنا المندوبين، ويمكنك توصيله بنفسك.",
        ][$this->event];
    }

    protected function getMessageEn(): string
    {
        [$id, $pharmacy, $courier, $total, $area] = $this->facts();

        return [
            self::AVAILABLE => "Order #{$id} from {$pharmacy}".($area ? " to {$area}" : '').'. Be the first to take it.',
            self::ASSIGNED => "{$courier} will collect order #{$id} from you.",
            self::RELEASED => "Order #{$id} has no delivery person any more and is open to others again.",
            self::DELIVERED => "{$courier} delivered order #{$id}".($this->order->cashIsOutstanding() ? " and will bring you {$total} EGP." : '.'),
            self::SETTLED => "{$pharmacy} confirmed receiving {$total} EGP for order #{$id}.",
            self::CANCELLED => "Order #{$id} from {$pharmacy} was cancelled. If you have the medicines, take them back to the pharmacy.",
            self::READY => "Order #{$id} is packed at {$pharmacy}. You can collect it now.",
            self::PAYMENT => $this->order->payed
                ? "The patient paid the pharmacy for order #{$id}. Collect nothing."
                : "Order #{$id} is not paid. Collect {$total} EGP on delivery.",
            self::CASH_DUE => "You still have {$total} EGP for order #{$id}. Hand it to {$pharmacy}.",
            self::PROBLEM => "{$courier} could not deliver order #{$id}: {$this->order->delivery_problem}",
            self::UNTAKEN => "Order #{$id} has no delivery person yet. We reminded them; you can also deliver it yourself.",
        ][$this->event];
    }

    private function facts(): array
    {
        $this->order->loadMissing(['pharmacy', 'deliveryUser', 'request.address.area']);

        return [
            $this->order->id,
            $this->order->pharmacy->name ?? '—',
            $this->order->deliveryUser->name ?? '—',
            number_format((float) $this->order->total_price, 2),
            $this->order->request?->address?->area?->name,
        ];
    }

    protected function getUrl(): ?string
    {
        // A released order is news for both sides; the pharmacy link would refuse the courier.
        return match (true) {
            $this->event === self::CASH_DUE => route('delivery.orders.index', ['tab' => 'cash']),
            $this->toCourier() => route('delivery.orders.index'),
            $this->event === self::RELEASED => null,
            default => route('pharmacies.orders.index'),
        };
    }

    protected function getNotificationData(): array
    {
        return ['type' => 'delivery_'.$this->event, 'order_id' => $this->order->id];
    }

    protected function getFcmData(): array
    {
        return $this->getNotificationData() + ['action' => 'view_order'];
    }
}
