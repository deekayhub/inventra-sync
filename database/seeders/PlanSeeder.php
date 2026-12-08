<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the default subscription plans.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'For small teams getting started with centralized inventory sync.',
                'monthly_price' => 29.00,
                'currency' => 'USD',
                'product_limit' => 100,
                'trial_days' => 14,
                'stripe_product_id' => null,
                'stripe_price_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'description' => 'For growing businesses managing more products across channels.',
                'monthly_price' => 79.00,
                'currency' => 'USD',
                'product_limit' => 1000,
                'trial_days' => 14,
                'stripe_product_id' => null,
                'stripe_price_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'description' => 'For high-volume operations that need a larger catalog limit.',
                'monthly_price' => 199.00,
                'currency' => 'USD',
                'product_limit' => 5000,
                'trial_days' => 14,
                'stripe_product_id' => null,
                'stripe_price_id' => null,
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->firstOrCreate(
                ['slug' => $plan['slug']],
                $plan,
            );
        }
    }
}
