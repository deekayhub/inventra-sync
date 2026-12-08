<x-admin-layout :title="__('Payment Gateway')">
    <x-slot name="header">
        <div class="admin-page-header-row flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <div class="min-w-0">
                <p class="admin-eyebrow text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-500">{{ __('Billing') }}</p>
                <h1 class="admin-title mt-2 text-2xl font-semibold tracking-tight text-zinc-950 sm:text-[28px]">{{ __('Payment Gateway') }}</h1>
                <p class="admin-subtitle mt-2 text-sm leading-6 text-zinc-500">{{ __('Configure Stripe credentials used for tenant subscriptions and checkout.') }}</p>
            </div>
            <a href="{{ route('admin.plans.index') }}" class="admin-button admin-button--quiet btn-quiet shrink-0">
                {{ __('Manage Plans') }}
            </a>
        </div>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)]">
        <form method="POST" action="{{ route('admin.billing.settings.update') }}" class="admin-form rounded-xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6">
            @csrf
            @method('PUT')

            <div class="mb-5">
                <h2 class="admin-panel-title text-sm font-semibold tracking-tight text-zinc-950">{{ __('Stripe credentials') }}</h2>
                <p class="admin-panel-subtitle mt-1 text-xs leading-5 text-zinc-500">{{ __('Saved values override <code>.env</code>. Leave secret fields blank to keep the current secret.') }}</p>
            </div>

            <div class="admin-form-grid form-grid">
                <div class="admin-form-field admin-form-field--full form-field-full">
                    <x-input-label for="stripe_key" :value="__('Publishable key')" />
                    <x-text-input id="stripe_key" name="stripe_key" type="text" :value="old('stripe_key', $settings['stripe_key'])" class="admin-input font-mono" placeholder="pk_test_..." autocomplete="off" />
                    <x-input-error :messages="$errors->get('stripe_key')" class="mt-2" />
                </div>

                <div class="admin-form-field form-field">
                    <div class="flex items-center justify-between gap-2">
                        <x-input-label for="stripe_secret" :value="__('Secret key')" />
                        <span @class([
                            'inline-flex rounded-md border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.08em]',
                            'border-emerald-200 bg-emerald-50 text-emerald-700' => $settings['stripe_secret_set'],
                            'border-zinc-200 bg-zinc-100 text-zinc-600' => ! $settings['stripe_secret_set'],
                        ])>{{ $settings['stripe_secret_set'] ? __('Saved') : __('Not set') }}</span>
                    </div>
                    <x-text-input id="stripe_secret" name="stripe_secret" type="password" class="admin-input font-mono" :placeholder="$settings['stripe_secret_set'] ? __('Leave blank to keep existing secret') : 'sk_test_...'" autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('stripe_secret')" class="mt-2" />
                </div>

                <div class="admin-form-field form-field">
                    <div class="flex items-center justify-between gap-2">
                        <x-input-label for="stripe_webhook_secret" :value="__('Webhook secret')" />
                        <span @class([
                            'inline-flex rounded-md border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.08em]',
                            'border-emerald-200 bg-emerald-50 text-emerald-700' => $settings['stripe_webhook_secret_set'],
                            'border-zinc-200 bg-zinc-100 text-zinc-600' => ! $settings['stripe_webhook_secret_set'],
                        ])>{{ $settings['stripe_webhook_secret_set'] ? __('Saved') : __('Not set') }}</span>
                    </div>
                    <x-text-input id="stripe_webhook_secret" name="stripe_webhook_secret" type="password" class="admin-input font-mono" :placeholder="$settings['stripe_webhook_secret_set'] ? __('Leave blank to keep existing secret') : 'whsec_...'" autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('stripe_webhook_secret')" class="mt-2" />
                </div>

                <div class="admin-form-field form-field">
                    <x-input-label for="cashier_currency" :value="__('Default currency')" />
                    <x-text-input id="cashier_currency" name="cashier_currency" type="text" maxlength="3" :value="old('cashier_currency', $settings['cashier_currency'])" class="admin-input uppercase" placeholder="usd" />
                    <p class="admin-field-hint mt-1.5 text-xs text-zinc-500">{{ __('Used as Cashier default currency (e.g. usd).') }}</p>
                    <x-input-error :messages="$errors->get('cashier_currency')" class="mt-2" />
                </div>
            </div>

            <div class="admin-actions mt-8 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-zinc-200 pt-6">
                <button type="submit" class="admin-button btn-primary">{{ __('Save Settings') }}</button>
                <p class="text-xs text-zinc-500">{{ __('Webhook endpoint:') }} <code class="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[11px]">/stripe/webhook</code></p>
            </div>
        </form>

        <div class="space-y-4">
            <section class="admin-panel rounded-xl border border-zinc-200 bg-white p-5 shadow-sm">
                <h2 class="admin-panel-title text-sm font-semibold tracking-tight text-zinc-950">{{ __('Configuration status') }}</h2>
                <p class="admin-panel-subtitle mt-1 text-xs leading-5 text-zinc-500">{{ __('Quick check before enabling tenant checkout.') }}</p>

                <dl class="mt-4 divide-y divide-zinc-100 text-sm">
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-zinc-500">{{ __('Plans') }}</dt>
                        <dd class="font-medium text-zinc-900 tabular-nums">{{ $plansCount }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-zinc-500">{{ __('Active plans') }}</dt>
                        <dd class="font-medium text-zinc-900 tabular-nums">{{ $activePlansCount }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-zinc-500">{{ __('Publishable key') }}</dt>
                        <dd @class(['font-medium', 'text-emerald-700' => filled($settings['stripe_key']), 'text-zinc-500' => blank($settings['stripe_key'])])>{{ filled($settings['stripe_key']) ? __('Set') : __('Missing') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-zinc-500">{{ __('Secret key') }}</dt>
                        <dd @class(['font-medium', 'text-emerald-700' => $settings['stripe_secret_set'], 'text-zinc-500' => ! $settings['stripe_secret_set']])>{{ $settings['stripe_secret_set'] ? __('Saved') : __('Missing') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-zinc-500">{{ __('Webhook secret') }}</dt>
                        <dd @class(['font-medium', 'text-emerald-700' => $settings['stripe_webhook_secret_set'], 'text-zinc-500' => ! $settings['stripe_webhook_secret_set']])>{{ $settings['stripe_webhook_secret_set'] ? __('Saved') : __('Missing') }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
                <p class="text-sm font-semibold text-amber-900">{{ __('Security note') }}</p>
                <p class="mt-1 text-xs leading-5 text-amber-800">{{ __('Secret keys are encrypted when stored in the database. If a secret is left blank, the app falls back to the environment configuration.') }}</p>
            </section>
        </div>
    </div>
</x-admin-layout>
