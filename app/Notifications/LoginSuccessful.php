<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LoginSuccessful extends Notification
{
    use Queueable;

    public function via(object $notifiable): array { return ['database']; }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'login_successful',
            'title' => 'Welcome back',
            'body' => 'You signed in to StitchFlow successfully.',
        ];
    }
}
