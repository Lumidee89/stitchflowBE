<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('user_id', $this->user()->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'complexity' => ['nullable', Rule::in(['simple', 'standard', 'complex'])],
            'measurement_id' => ['nullable', 'integer', Rule::exists('measurements', 'id')->where('customer_id', $this->integer('customer_id'))],
            'measurement_snapshot' => ['nullable', 'array'],
            'status' => ['nullable', new Enum(OrderStatus::class)],
            'price' => ['required', 'numeric', 'min:0'],
            'deposit_paid' => ['nullable', 'numeric', 'min:0'],
            'balance_due' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'order_group_id' => ['nullable', 'integer', Rule::exists('order_groups', 'id')->where('user_id', $this->user()->id)],
        ];
    }
}
