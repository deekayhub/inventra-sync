<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyPlatformBillingSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $key = PlatformSetting::get('stripe.key');
            $secret = PlatformSetting::getSecret('stripe.secret');
            $webhook = PlatformSetting::getSecret('stripe.webhook_secret');
            $currency = PlatformSetting::get('cashier.currency');

            if (is_string($key) && $key !== '') {
                config(['cashier.key' => $key]);
            }
            if (is_string($secret) && $secret !== '') {
                config(['cashier.secret' => $secret]);
            }
            if (is_string($webhook) && $webhook !== '') {
                config(['cashier.webhook.secret' => $webhook]);
            }
            if (is_string($currency) && $currency !== '') {
                config(['cashier.currency' => strtolower($currency)]);
            }
        } catch (\Throwable) {
            // Keep env-config fallback when settings table is unavailable (e.g. before migration).
        }

        return $next($request);
    }
}
