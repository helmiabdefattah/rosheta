<?php

namespace App\Notifications;

use App\Models\Order;

/** Tells the patient their order could not be handed over, and whom to call. */
class DeliveryProblemNotification extends BaseNotification
{
    protected bool $sendPush = true;
    protected bool $sendMail = false;

    public function __construct(public Order $order)
    {
    }

    protected function getTitleAr(): string
    {
        return 'تعذّر توصيل طلبك';
    }

    protected function getTitleEn(): string
    {
        return 'We could not deliver your order';
    }

    protected function getMessageAr(): string
    {
        return "لم يتمكن المندوب من تسليم الطلب #{$this->order->id}: {$this->order->delivery_problem}. اتصل بالمندوب أو الصيدلية لتحديد موعد آخر.";
    }

    protected function getMessageEn(): string
    {
        return "Order #{$this->order->id} could not be handed over: {$this->order->delivery_problem}. Call the delivery person or the pharmacy to arrange another time.";
    }

    protected function getUrl(): ?string
    {
        return route('client.orders.index');
    }

    protected function getNotificationData(): array
    {
        return ['type' => 'delivery_problem', 'order_id' => $this->order->id];
    }

    protected function getFcmData(): array
    {
        return $this->getNotificationData() + ['action' => 'view_order'];
    }
}
