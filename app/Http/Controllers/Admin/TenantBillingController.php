<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TenantBillingController extends Controller
{
    public function updatePlan(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $plan = Plan::query()->findOrFail((int) $validated['plan_id']);
        $trialEndsAt = $tenant->trialEndsAt();

        if (! $tenant->hasUsedTrial() && ! $tenant->subscribed('default') && $trialEndsAt === null) {
            $trialEndsAt = now()->addDays(max(0, (int) $plan->trial_days));
            $tenant->assignPlan($plan, $trialEndsAt, true);
            $tenant->forceFill(['trial_ends_at' => $trialEndsAt])->save();
        } else {
            $tenant->assignPlan($plan, $trialEndsAt, false);
        }

        $subscription = $tenant->subscription('default');
        if ($subscription && filled($plan->stripe_price_id) && filled((string) config('cashier.secret'))) {
            try {
                $subscription->swap($plan->stripe_price_id);
            } catch (\Throwable) {
                // Keep local plan assignment; Stripe sync can be reconciled later.
            }
        }

        return back()->with('status', __('Tenant plan updated.'));
    }

    public function extendTrial(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'trial_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $currentEnd = $tenant->trialEndsAt();
        $base = $currentEnd && $currentEnd->isFuture() ? $currentEnd : now();
        $newEnd = $base->copy()->addDays((int) $validated['trial_days']);

        $tenant->update([
            'trial_ends_at' => $newEnd->toIso8601String(),
            'trial_used_at' => $tenant->getAttribute('trial_used_at') ?: now()->toIso8601String(),
        ]);
        $tenant->forceFill(['trial_ends_at' => $newEnd])->save();

        return back()->with('status', __('Trial extended to :date.', ['date' => $newEnd->format('M j, Y')]));
    }

    public function endTrial(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['trial_ends_at' => now()->subMinute()->toIso8601String()]);
        $tenant->forceFill(['trial_ends_at' => now()->subMinute()])->save();

        return back()->with('status', __('Trial ended for this tenant.'));
    }
}
