<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Stancl\Tenancy\Facades\Tenancy;

class BillingController extends Controller
{
    public function checkout(Request $request, Plan $plan): RedirectResponse
    {
        $tenant = Tenancy::tenant();
        if (! $tenant instanceof Tenant) {
            abort(403);
        }

        $checkout = $tenant->newSubscription('default', $plan->stripe_price_id)
            ->trialDays($plan->trial_days)
            ->checkout([
                'success_url' => route('dashboard').'?checkout=success',
                'cancel_url' => route('dashboard').'?checkout=cancel',
            ]);

        return redirect($checkout->url);
    }

    public function index(): View
    {
        return view('tenant.billing.index');
    }

    public function show(): JsonResponse
    {
        $tenant = Tenancy::tenant();
        if (! $tenant instanceof Tenant) {
            return response()->json(['success' => false, 'message' => 'Tenant not found'], 404);
        }

        // Get current subscription
        $subscription = $tenant->subscribed('default') ? $tenant->subscription('default') : null;

        $stripePriceId = $subscription?->stripe_price;
        $plan = $stripePriceId ? Plan::where('stripe_price_id', $stripePriceId)->first() : null;

        // Get product count
        $productsCount = Product::query()->where('tenant_id', $tenant->id)->whereNull('deleted_at')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'plan' => $plan ? [
                    'name' => $plan->name,
                    'product_limit' => $plan->product_limit,
                ] : null,
                'subscription' => $subscription ? [
                    'status' => $subscription->stripe_status ?? $subscription->status,
                    'interval' => 'monthly',
                    'products_count' => $productsCount,
                    'trial_end' => $subscription->trial_ends_at?->toISOString(),
                    'current_period_end' => $subscription->ends_at?->toISOString(),
                ] : [
                    'status' => 'none',
                    'interval' => 'monthly',
                    'products_count' => $productsCount,
                    'trial_end' => null,
                    'current_period_end' => null,
                ],
                'products_count' => $productsCount,
            ],
        ]);
    }

    public function changePlan(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'trial_days' => 'sometimes|integer|min:0',
        ]);

        $tenant = Tenancy::tenant();
        if (! $tenant instanceof Tenant) {
            return response()->json(['success' => false, 'message' => 'Tenant not found'], 404);
        }

        $plan = Plan::find($request->plan_id);
        if (! $plan || ! $plan->is_active) {
            return response()->json(['success' => false, 'message' => 'Plan not found or inactive'], 404);
        }

        try {
            $tenant->newSubscription('default', $plan->stripe_price_id)
                ->trialDays($request->trial_days ?? $plan->trial_days)
                ->update();

            return response()->json([
                'success' => true,
                'message' => 'Plan changed successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getPlans(): JsonResponse
    {
        $plans = Plan::where('is_active', true)->get(['id', 'name', 'slug', 'monthly_price', 'stripe_price_id']);

        return response()->json([
            'success' => true,
            'plans' => $plans->map(fn ($plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'monthly_price' => $plan->monthly_price,
                'stripe_price_id' => $plan->stripe_price_id,
            ]),
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $tenant = Tenancy::tenant();
        if (! $tenant instanceof Tenant) {
            return response()->json(['success' => false, 'message' => 'Tenant not found'], 404);
        }

        try {
            $tenant->subscription('default')->cancel();

            return response()->json([
                'success' => true,
                'message' => 'Subscription will be canceled at the end of the current billing period',
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
