<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = $this->tenant();
        $plans = Plan::query()->where('is_active', true)->orderBy('monthly_price')->get();
        $summary = $this->summary($tenant);

        return view('tenant.billing.index', [
            'plans' => $plans,
            'summary' => $summary,
            'canManageBilling' => $request->user()?->can('workspace.update') ?? false,
        ]);
    }

    public function show(): JsonResponse
    {
        $tenant = $this->tenant();

        return response()->json([
            'success' => true,
            'data' => $this->summary($tenant),
        ]);
    }

    public function getPlans(): JsonResponse
    {
        $plans = Plan::query()->where('is_active', true)->orderBy('monthly_price')->get();

        return response()->json([
            'success' => true,
            'plans' => $plans->map(fn (Plan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'slug' => $plan->slug,
                'description' => $plan->description,
                'monthly_price' => (float) $plan->monthly_price,
                'currency' => $plan->currency,
                'product_limit' => $plan->product_limit,
                'trial_days' => $plan->trial_days,
                'stripe_price_id' => $plan->stripe_price_id,
                'is_active' => $plan->is_active,
            ])->values(),
        ]);
    }

    public function checkout(Request $request, Plan $plan): RedirectResponse
    {
        $tenant = $this->tenant();
        abort_unless($request->user()?->can('workspace.update'), 403);

        if (! $plan->is_active) {
            return back()->with('error', __('Selected plan is not active.'));
        }

        $stripeSecret = (string) config('cashier.secret');
        $stripePriceId = $plan->stripe_price_id;

        // Local mode: if Stripe is not configured, assign plan and start/keep local trial.
        if (blank($stripeSecret) || blank($stripePriceId)) {
            $this->assignPlanLocally($tenant, $plan);

            return redirect()->route('billing.index')->with('status', __('Plan updated. Stripe is not configured, so this workspace is using local trial/billing management.'));
        }

        $subscription = $tenant->subscription('default');
        $trialDays = (! $tenant->hasUsedTrial() && ! $subscription) ? max(0, (int) $plan->trial_days) : 0;

        $builder = $tenant->newSubscription('default', $stripePriceId);
        if ($trialDays > 0) {
            $builder->trialDays($trialDays);
        }

        $checkout = $builder->checkout([
            'success_url' => route('billing.index').'?checkout=success',
            'cancel_url' => route('billing.index').'?checkout=cancel',
        ]);

        $tenant->assignPlan($plan, $trialDays > 0 ? now()->addDays($trialDays) : $tenant->trialEndsAt(), $trialDays > 0);
        if ($trialDays > 0) {
            $tenant->forceFill(['trial_ends_at' => now()->addDays($trialDays)])->save();
        }

        return redirect()->away($checkout->url);
    }

    public function changePlan(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $tenant = $this->tenant();
        abort_unless($request->user()?->can('workspace.update'), 403);

        $plan = Plan::query()->where('is_active', true)->findOrFail($validated['plan_id']);
        $subscription = $tenant->subscription('default');
        $stripeSecret = (string) config('cashier.secret');

        try {
            if ($subscription && filled($stripeSecret) && filled($plan->stripe_price_id)) {
                $subscription->swap($plan->stripe_price_id);
            }

            $this->assignPlanLocally($tenant, $plan, false);

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => __('Plan changed successfully.')]);
            }

            return back()->with('status', __('Plan changed successfully.'));
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return back()->with('error', __('Unable to change plan: :message', ['message' => $e->getMessage()]));
        }
    }

    public function cancel(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->tenant();
        abort_unless($request->user()?->can('workspace.update'), 403);

        $subscription = $tenant->subscription('default');

        try {
            if ($subscription && ! $subscription->canceled()) {
                $subscription->cancel();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => __('Subscription will be canceled at the end of the current billing period.'),
                ]);
            }

            return back()->with('status', __('Subscription will be canceled at the end of the current billing period.'));
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return back()->with('error', __('Unable to cancel subscription.'));
        }
    }

    public function resume(Request $request): RedirectResponse
    {
        $tenant = $this->tenant();
        abort_unless($request->user()?->can('workspace.update'), 403);

        $subscription = $tenant->subscription('default');

        if ($subscription && $subscription->onGracePeriod()) {
            $subscription->resume();

            return back()->with('status', __('Subscription resumed.'));
        }

        return back()->with('error', __('No resumable subscription was found.'));
    }

    public function portal(Request $request): RedirectResponse
    {
        $tenant = $this->tenant();
        abort_unless($request->user()?->can('workspace.update'), 403);

        if (blank((string) config('cashier.secret')) || blank($tenant->stripe_id)) {
            return back()->with('error', __('Stripe billing portal is not available for this workspace yet.'));
        }

        return $tenant->redirectToBillingPortal(route('billing.index'));
    }

    private function tenant(): Tenant
    {
        $tenant = tenant();

        abort_unless($tenant instanceof Tenant, 403);

        return $tenant;
    }

    private function assignPlanLocally(Tenant $tenant, Plan $plan, bool $startTrialIfEligible = true): void
    {
        $trialEndsAt = $tenant->trialEndsAt();

        if ($startTrialIfEligible && ! $tenant->hasUsedTrial() && ! $tenant->subscribed('default')) {
            $trialEndsAt = now()->addDays(max(0, (int) $plan->trial_days));
            $tenant->assignPlan($plan, $trialEndsAt, true);
            $tenant->forceFill(['trial_ends_at' => $trialEndsAt])->save();

            return;
        }

        $tenant->assignPlan($plan, $trialEndsAt, false);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Tenant $tenant): array
    {
        $subscription = $tenant->subscription('default');
        $stripePriceId = $subscription?->stripe_price;
        $plan = $stripePriceId
            ? Plan::query()->where('stripe_price_id', $stripePriceId)->first()
            : $tenant->plan();

        $productsCount = Product::query()->where('tenant_id', $tenant->id)->whereNull('deleted_at')->count();
        $trialEndsAt = $subscription?->trial_ends_at ?? $tenant->trialEndsAt();
        $status = $tenant->billingStatusLabel();
        $onGracePeriod = (bool) ($subscription?->onGracePeriod());
        $endsAt = $subscription?->ends_at;

        $portalAvailable = filled((string) config('cashier.secret')) && filled($tenant->stripe_id);
        $stripeCheckoutAvailable = filled((string) config('cashier.secret'));

        return [
            'plan' => $plan ? [
                'id' => $plan->id,
                'name' => $plan->name,
                'slug' => $plan->slug,
                'description' => $plan->description,
                'monthly_price' => (float) $plan->monthly_price,
                'currency' => $plan->currency,
                'product_limit' => $plan->product_limit,
                'trial_days' => $plan->trial_days,
            ] : null,
            'subscription' => [
                'status' => $status,
                'stripe_status' => $subscription?->stripe_status,
                'interval' => 'monthly',
                'products_count' => $productsCount,
                'trial_end' => $trialEndsAt?->toISOString(),
                'trial_days_remaining' => $trialEndsAt ? max(0, (int) now()->startOfDay()->diffInDays($trialEndsAt->copy()->startOfDay(), false)) : null,
                'current_period_end' => $endsAt?->toISOString(),
                'on_grace_period' => $onGracePeriod,
                'cancel_at_period_end' => $onGracePeriod,
                'has_subscription' => (bool) $subscription,
            ],
            'products_count' => $productsCount,
            'usage' => [
                'used' => $productsCount,
                'limit' => $plan?->product_limit ?? 0,
                'remaining' => $plan ? max(0, $plan->product_limit - $productsCount) : null,
                'percentage' => $plan && $plan->product_limit > 0 ? min(100, round(($productsCount / $plan->product_limit) * 100, 1)) : 0,
            ],
            'billing' => [
                'stripe_checkout_available' => $stripeCheckoutAvailable,
                'portal_available' => $portalAvailable,
                'can_resume' => $onGracePeriod,
                'manage_url' => route('billing.index'),
            ],
        ];
    }
}
