<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'title' => $this->title,
            'description' => $this->description,
            'complexity' => $this->complexity,
            'order_group_id' => $this->order_group_id,
            'measurement_id' => $this->measurement_id,
            'measurement_snapshot' => $this->measurement_snapshot,
            'status' => $this->status->value,
            'price' => (float) $this->price,
            'deposit_paid' => (float) $this->deposit_paid,
            'balance_due' => (float) $this->balance_due,
            'due_date' => $this->due_date?->toDateString(),
            'delivery_risk' => $this->delivery_risk,
            'delivery_prediction' => $this->delivery_prediction,
            'total_expenses' => (float) ($this->expenses_sum_amount ?? ($this->relationLoaded('expenses') ? $this->expenses->sum('amount') : 0)),
            'gross_profit' => (float) $this->price - (float) ($this->expenses_sum_amount ?? ($this->relationLoaded('expenses') ? $this->expenses->sum('amount') : 0)),
            'expenses' => $this->whenLoaded('expenses'),
            'fit_feedback' => $this->whenLoaded('fitFeedback'),
            'wardrobe_item' => $this->whenLoaded('wardrobeItem'),
            'status_history' => OrderStatusHistoryResource::collection($this->whenLoaded('statusHistory')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
