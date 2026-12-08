<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.billing.settings', [
            'plansCount' => Plan::query()->count(),
            'activePlansCount' => Plan::query()->where('is_active', true)->count(),
            'settings' => [
                'stripe_key' => (string) PlatformSetting::get('stripe.key', ''),
                'stripe_secret_set' => (string) PlatformSetting::get('stripe.secret', '') !== '',
                'stripe_webhook_secret_set' => (string) PlatformSetting::get('stripe.webhook_secret', '') !== '',
                'cashier_currency' => (string) PlatformSetting::get('cashier.currency', config('cashier.currency', 'usd')),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'stripe_key' => ['nullable', 'string', 'max:255'],
            'stripe_secret' => ['nullable', 'string', 'max:255'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:255'],
            'cashier_currency' => ['required', 'string', 'size:3'],
        ]);

        PlatformSetting::set('stripe.key', $data['stripe_key'] ?? '', false);
        if (! empty($data['stripe_secret'])) {
            PlatformSetting::set('stripe.secret', $data['stripe_secret'], true);
        }
        if (! empty($data['stripe_webhook_secret'])) {
            PlatformSetting::set('stripe.webhook_secret', $data['stripe_webhook_secret'], true);
        }
        PlatformSetting::set('cashier.currency', strtolower($data['cashier_currency']), false);

        return back()->with('status', __('Payment gateway settings saved.'));
    }
}
