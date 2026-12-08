<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Tenant;

class SubscriptionLimitService
{
    public function currentPlan(Tenant $tenant): ?Plan
    {
        $subscription = $tenant->subscription('default');
        if (! $subscription || ! $subscription->stripe_price) {
            return null;
        }

        return Plan::where('stripe_price_id', $subscription->stripe_price)->first();
    }

    public function productUsage(Tenant $tenant): int
    {
        return Product::where('tenant_id', $tenant->id)->count();
    }

    public function canCreateProduct(Tenant $tenant): bool
    {
        $plan = $this->currentPlan($tenant);
        if (! $plan) {
            return false;
        }

        return $this->productUsage($tenant) < $plan->product_limit;
    }
}
