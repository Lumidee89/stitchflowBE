<?php

namespace App\Http\Requests\Measurement;

use App\Enums\MeasurementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreMeasurementRequest extends FormRequest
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
            'type' => ['required', new Enum(MeasurementType::class)],
            'fields' => ['required', 'array'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
