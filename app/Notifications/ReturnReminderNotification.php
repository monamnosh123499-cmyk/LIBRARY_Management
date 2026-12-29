<?php

namespace App\Notifications;

use App\Models\OrderItem;
use Illuminate\Notifications\Notification;

class ReturnReminderNotification extends Notification
{
    public function __construct(
        private OrderItem $item,
        private int $daysLeft,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'         => 'return_reminder',
            'order_item_id' => $this->item->id,
            'order_number' => $this->item->order->order_number,
            'return_date'  => $this->item->return_date->toDateString(),
            'days_left'    => $this->daysLeft,
            'message' => $this->daysLeft > 0
                ? "باقي {$this->daysLeft} يوم لإرجاع كتابك"
                : 'اليوم آخر موعد لإرجاع كتابك',
        ];
    }
}
