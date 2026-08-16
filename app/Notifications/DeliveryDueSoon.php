<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DeliveryDueSoon extends Notification
{
    use Queueable;

    public function __construct(private readonly Order $order) {}
    public function via(object $notifiable): array { return ['database']; }

    public function toArray(object $notifiable): array
    {
        $days = now()->startOfDay()->diffInDays($this->order->due_date, false);
        $when = $days <= 0 ? 'today' : ($days === 1 ? 'tomorrow' : "in {$days} days");
        return [
            'type' => 'delivery_due_soon', 'order_id' => $this->order->id,
            'title' => 'Delivery approaching',
            'body' => "\"{$this->order->title}\" is due {$when}.",
        ];
    }
}
