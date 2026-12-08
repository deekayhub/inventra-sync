<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'monthly_price', 'currency',
        'product_limit', 'trial_days', 'stripe_product_id', 'stripe_price_id', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'product_limit' => 'integer',
            'trial_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
