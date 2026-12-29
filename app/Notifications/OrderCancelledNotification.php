<?php

namespace App\Notifications;

use App\Models\Order;

/** Tells the other side that an order was cancelled (orders.cancelled_by says who did it). */
class OrderCancelledNotification extends BaseNotification
{
    protected bool $sendPush = true;
    protected bool $sendMail = false;

    public function __construct(public Order $order)
    {
    }

    private function byPharmacy(): bool
    {
        return $this->order->cancelled_by === 'pharmacy';
    }

    private function reopened(): bool
    {
        return $this->order->request?->status === 'pending';
    }

    private function reason(): string
    {
        return $this->order->cancel_reason ? ' ('.$this->order->cancel_reason.')' : '';
    }

    protected function getTitleAr(): string
    {
        return 'تم إلغاء الطلب';
    }

    protected function getTitleEn(): string
    {
        return 'Order cancelled';
    }

    protected function getMessageAr(): string
    {
        return $this->byPharmacy()
            ? "ألغت الصيدلية طلبك #{$this->order->id}{$this->reason()}."
                .($this->order->payed ? ' ستعيد لك الصيدلية ما دفعته.' : '')
                .($this->reopened() ? ' أعدنا فتح طلبك لتصلك عروض من صيدليات أخرى.' : '')
            : "ألغى المريض الطلب #{$this->order->id}{$this->reason()}.";
    }

    protected function getMessageEn(): string
    {
        return $this->byPharmacy()
            ? "The pharmacy cancelled your order #{$this->order->id}{$this->reason()}."
                .($this->order->payed ? ' It will return what you paid.' : '')
                .($this->reopened() ? ' Your request is open again for other pharmacies.' : '')
            : "The patient cancelled order #{$this->order->id}{$this->reason()}.";
    }

    protected function getUrl(): ?string
    {
        return $this->byPharmacy() ? route('client.orders.index') : route('pharmacies.orders.index');
    }

    protected function getNotificationData(): array
    {
        return [
            'type' => 'order_cancelled',
            'order_id' => $this->order->id,
            'request_id' => $this->order->client_request_id,
            'cancelled_by' => $this->order->cancelled_by,
        ];
    }

    protected function getFcmData(): array
    {
        return $this->getNotificationData() + ['action' => 'view_order'];
    }
}
