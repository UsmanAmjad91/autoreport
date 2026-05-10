<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VinReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'vin',
        'make',
        'model',
        'model_year',
        'vehicle_type',
        'body_class',
        'manufacturer',
        'plant_country',
        'engine',
        'fuel_type',
        'transmission',
        'recalls_count',
        'provider',
        'decoded_data',
        'recalls_data',
        'extra_data',
        'is_valid_vin',
        'error_message',
    ];

    protected $casts = [
        'decoded_data' => 'array',
        'recalls_data' => 'array',
        'extra_data'   => 'array',
        'is_valid_vin' => 'boolean',
        'recalls_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Friendly label like "2021 Ford Mustang".
     */
    public function getDisplayNameAttribute(): string
    {
        $parts = array_filter([$this->model_year, $this->make, $this->model]);
        return $parts ? implode(' ', $parts) : $this->vin;
    }
}
