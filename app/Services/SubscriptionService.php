<?php

namespace App\Services;

use App\Models\SubscriptionPayment;
use App\Models\DesignerReward;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use RuntimeException;

class SubscriptionService
{
    public function __construct(private DesignerRewardService $rewards) {}
    public function plans(): array
    {
        return collect(config('subscriptions.plans'))->map(fn ($plan, $key) => [
            'id' => $key,
            'name' => $plan['name'],
            'amount' => $plan['amount_kobo'] / 100,
            'amount_kobo' => $plan['amount_kobo'],
            'months' => $plan['months'],
        ])->values()->all();
    }

    public function initialize(User $user, string $plan, string $callbackUrl, ?string $billingEmail = null): array
    {
        abort_unless($user->isDesigner(), 403, 'Subscriptions are only required for designer accounts.');
        $definition = config("subscriptions.plans.$plan");
        abort_unless($definition, 422, 'Invalid subscription plan.');

        $secret = config('services.paystack.secret_key');
        if (! $secret) throw new RuntimeException('Paystack is not configured. Add PAYSTACK_SECRET_KEY to the backend environment.');

        $reference = 'STF-'.Str::upper(Str::random(20));
        $gross = (int) $definition['amount_kobo'];
        $credit = min($gross, $this->rewards->balance($user));
        $payment = SubscriptionPayment::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'plan' => $plan,
            'amount_kobo' => $gross - $credit,
            'gross_amount_kobo' => $gross,
            'reward_credit_kobo' => $credit,
        ]);
        if ($credit > 0) DesignerReward::create(['designer_id'=>$user->id,'subscription_payment_id'=>$payment->id,'type'=>'subscription_credit','event_key'=>'subscription-credit:'.$reference,'amount_kobo'=>-$credit,'description'=>'Credit applied to '.$definition['name'].' subscription']);
        if ($payment->amount_kobo === 0) {
            $payment->update(['provider'=>'rewards']);
            $this->activate($payment, ['id'=>'rewards-'.$payment->id,'paid_at'=>now()->toISOString()]);
            return ['authorization_url'=>null,'access_code'=>null,'reference'=>$reference,'fully_credited'=>true,'credit_applied'=>$credit/100];
        }

        try {
            $response = Http::withToken($secret)->acceptJson()->post(config('services.paystack.base_url').'/transaction/initialize', [
            'email' => $billingEmail ?: $user->email,
            'amount' => $payment->amount_kobo,
            'currency' => 'NGN',
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'metadata' => ['user_id' => $user->id, 'plan' => $plan, 'product' => 'StitchFlow'],
            ])->throw()->json();
        } catch (RequestException $exception) {
            SubscriptionPayment::where('reference', $reference)->update([
                'status' => 'failed',
                'provider_payload' => $exception->response->json(),
            ]);
            if ($credit > 0) DesignerReward::create(['designer_id'=>$user->id,'subscription_payment_id'=>$payment->id,'type'=>'credit_release','event_key'=>'credit-release:'.$reference,'amount_kobo'=>$credit,'description'=>'Credit returned after checkout error']);
            throw new RuntimeException($exception->response->json('message') ?: 'Paystack could not start this payment.');
        }

        if (! ($response['status'] ?? false)) throw new RuntimeException($response['message'] ?? 'Unable to start payment.');

        return [...$response['data'], 'fully_credited'=>false, 'credit_applied'=>$credit/100, 'amount_due'=>$payment->amount_kobo/100];
    }

    public function verify(string $reference): SubscriptionPayment
    {
        $payment = SubscriptionPayment::where('reference', $reference)->firstOrFail();
        if ($payment->status === 'successful') return $payment;

        $secret = config('services.paystack.secret_key');
        if (! $secret) throw new RuntimeException('Paystack is not configured.');
        $result = Http::withToken($secret)->acceptJson()
            ->get(config('services.paystack.base_url').'/transaction/verify/'.rawurlencode($reference))->throw()->json('data');

        if (($result['status'] ?? null) !== 'success' || (int) ($result['amount'] ?? 0) !== $payment->amount_kobo || ($result['currency'] ?? null) !== 'NGN') {
            $payment->update(['status' => 'failed', 'provider_payload' => $result]);
            throw new RuntimeException('The payment could not be verified.');
        }

        return $this->activate($payment, $result);
    }

    private function activate(SubscriptionPayment $payment, array $result): SubscriptionPayment
    {
        return DB::transaction(function () use ($payment, $result) {
            $payment->refresh();
            if ($payment->status === 'successful') return $payment;

            $months = config("subscriptions.plans.{$payment->plan}.months");
            $existing = $payment->user->subscription;
            $startsAt = $existing?->ends_at?->isFuture() ? $existing->ends_at : now();
            $subscription = $payment->user->subscription()->updateOrCreate([], [
                'plan' => $payment->plan,
                'status' => 'active',
                'provider' => 'paystack',
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMonthsNoOverflow($months),
                'cancelled_at' => null,
            ]);
            $payment->update([
                'subscription_id' => $subscription->id,
                'status' => 'successful',
                'provider_transaction_id' => (string) ($result['id'] ?? ''),
                'paid_at' => $result['paid_at'] ?? now(),
                'provider_payload' => $result,
            ]);
            return $payment->fresh();
        });
    }
}
