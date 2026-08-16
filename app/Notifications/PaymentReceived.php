<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentReceived extends Notification
{
    use Queueable;

    public function __construct(private readonly Payment $payment)
    {
    }

    /**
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
        $order = $this->payment->order;

        return [
            'type' => 'payment_received',
            'order_id' => $order->id,
            'order_title' => $order->title,
            'amount' => (float) $this->payment->amount,
            'balance_due' => (float) $order->balance_due,
            'title' => 'Payment Received',
            'body' => sprintf(
                '₦%s received for "%s". Balance: ₦%s',
                number_format((float) $this->payment->amount, 2),
                $order->title,
                number_format((float) $order->balance_due, 2)
            ),
        ];
    }
}
