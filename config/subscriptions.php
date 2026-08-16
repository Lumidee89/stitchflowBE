<?php

return [
    'trial_days' => (int) env('SUBSCRIPTION_TRIAL_DAYS', 14),
    'plans' => [
        'monthly' => ['name' => 'Monthly', 'amount_kobo' => (int) env('SUBSCRIPTION_MONTHLY_KOBO', 300000), 'months' => 1],
        'annual' => ['name' => 'Annual', 'amount_kobo' => (int) env('SUBSCRIPTION_ANNUAL_KOBO', 3000000), 'months' => 12],
    ],
];
