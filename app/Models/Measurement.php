<?php

namespace App\Models;

use App\Enums\MeasurementType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'type',
        'fields',
        'version',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => MeasurementType::class,
            'fields' => 'array',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
