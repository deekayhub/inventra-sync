<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantHasBillingAccess
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();
        $user = $request->user();

        if (! $tenant instanceof Tenant || ! $user) {
            return $next($request);
        }

        // Always allow these routes so tenants can fix billing / auth state.
        if ($request->routeIs(
            'billing.*',
            'tenant.verification.*',
            'verification.*',
            'logout',
            'profile.*',
            'password.*',
            'tenant.notifications.*',
        )) {
            return $next($request);
        }

        $freshTenant = Tenant::query()->find($tenant->getTenantKey()) ?? $tenant;

        if ($freshTenant->hasBillingAccess()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('An active subscription or trial is required.'),
                'billing_status' => $freshTenant->billingStatusLabel(),
            ], 402);
        }

        return redirect()->route('billing.index')
            ->with('error', __('Your trial or subscription has ended. Choose a plan to continue.'));
    }
}
