<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Notifications\PaymentReceived;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * List payments recorded against an order.
     */
    public function index(Request $request, Order $order)
    {
        $this->authorize('view', $order);

        return PaymentResource::collection($order->payments()->latest('paid_at')->get());
    }

    /**
     * Record a payment against an order and roll the balance forward.
     */
    public function store(StorePaymentRequest $request, Order $order)
    {
        $this->authorize('update', $order);

        $payment = $order->payments()->create([
            ...$request->validated(),
            'paid_at' => $request->validated('paid_at') ?? now(),
        ]);

        $order->increment('deposit_paid', $payment->amount);
        $order->decrement('balance_due', $payment->amount);

        $order->loadMissing('customer.account');
        $order->customer?->account?->notify(new PaymentReceived($payment));

        return new PaymentResource($payment);
    }

    /**
     * Show a single payment.
     */
    public function show(Request $request, Payment $payment)
    {
        $this->authorize('view', $payment->order);

        return new PaymentResource($payment);
    }

    /**
     * Update a payment record.
     */
    public function update(UpdatePaymentRequest $request, Payment $payment)
    {
        $this->authorize('update', $payment->order);

        $payment->update($request->validated());

        return new PaymentResource($payment);
    }

    /**
     * Delete a payment record.
     */
    public function destroy(Request $request, Payment $payment)
    {
        $this->authorize('update', $payment->order);

        $payment->delete();

        return response()->json(status: 204);
    }
}
