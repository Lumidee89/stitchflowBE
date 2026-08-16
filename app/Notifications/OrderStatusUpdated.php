<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(private readonly Order $order)
    {
    }

    /**
     * Database-only for now - no mail/SMS/push provider is configured yet
     * (Firebase Cloud Messaging is Phase 3 per the product README).
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'order_status_updated',
            'order_id' => $this->order->id,
            'order_title' => $this->order->title,
            'status' => $this->order->status->value,
            'title' => 'Order Update',
            'body' => "\"{$this->order->title}\" is now {$this->order->status->value}.",
        ];
    }
}
