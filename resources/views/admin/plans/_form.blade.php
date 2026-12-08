@php($plan = $plan ?? null)

<div class="admin-form-grid form-grid">
    <div class="admin-form-field form-field">
        <x-input-label for="plan_name" :value="__('Name')" />
        <x-text-input id="plan_name" name="name" type="text" :value="old('name', $plan?->name)" required placeholder="Starter" class="admin-input" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div class="admin-form-field form-field">
        <x-input-label for="plan_slug" :value="__('Slug')" />
        <x-text-input id="plan_slug" name="slug" type="text" :value="old('slug', $plan?->slug)" required placeholder="starter" class="admin-input font-mono" />
        <p class="admin-field-hint mt-1.5 text-xs text-zinc-500">{{ __('Used internally and for unique identification.') }}</p>
        <x-input-error :messages="$errors->get('slug')" class="mt-2" />
    </div>

    <div class="admin-form-field admin-form-field--full form-field-full">
        <x-input-label for="plan_description" :value="__('Description')" />
        <textarea id="plan_description" name="description" rows="3" class="admin-input field-input min-h-24" placeholder="{{ __('Short summary shown on pricing cards (optional).') }}">{{ old('description', $plan?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="admin-form-field form-field">
        <x-input-label for="plan_monthly_price" :value="__('Monthly price')" />
        <x-text-input id="plan_monthly_price" name="monthly_price" type="number" step="0.01" min="0" :value="old('monthly_price', $plan?->monthly_price)" required class="admin-input" />
        <x-input-error :messages="$errors->get('monthly_price')" class="mt-2" />
    </div>

    <div class="admin-form-field form-field">
        <x-input-label for="plan_currency" :value="__('Currency')" />
        <x-text-input id="plan_currency" name="currency" type="text" maxlength="3" :value="old('currency', $plan?->currency ?? 'USD')" required class="admin-input uppercase" placeholder="USD" />
        <x-input-error :messages="$errors->get('currency')" class="mt-2" />
    </div>

    <div class="admin-form-field form-field">
        <x-input-label for="plan_product_limit" :value="__('Product limit')" />
        <x-text-input id="plan_product_limit" name="product_limit" type="number" min="0" :value="old('product_limit', $plan?->product_limit)" required class="admin-input" />
        <x-input-error :messages="$errors->get('product_limit')" class="mt-2" />
    </div>

    <div class="admin-form-field form-field">
        <x-input-label for="plan_trial_days" :value="__('Trial days')" />
        <x-text-input id="plan_trial_days" name="trial_days" type="number" min="0" :value="old('trial_days', $plan?->trial_days ?? 14)" required class="admin-input" />
        <x-input-error :messages="$errors->get('trial_days')" class="mt-2" />
    </div>
</div>

<div class="admin-form-divider my-8 border-t border-zinc-200"></div>

<div class="mb-5 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h2 class="admin-panel-title text-sm font-semibold tracking-tight text-zinc-950">{{ __('Stripe mapping') }}</h2>
        <p class="admin-panel-subtitle mt-1 text-xs leading-5 text-zinc-500">{{ __('Map this plan to Stripe product/price IDs used by checkout.') }}</p>
    </div>
    <label for="plan_is_active" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm text-zinc-700">
        <input id="plan_is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan?->is_active ?? true)) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500" />
        <span class="font-medium">{{ __('Active plan') }}</span>
    </label>
</div>

<div class="admin-form-grid form-grid">
    <div class="admin-form-field form-field">
        <x-input-label for="plan_stripe_product_id" :value="__('Stripe product ID')" />
        <x-text-input id="plan_stripe_product_id" name="stripe_product_id" type="text" :value="old('stripe_product_id', $plan?->stripe_product_id)" class="admin-input font-mono" placeholder="prod_..." />
        <x-input-error :messages="$errors->get('stripe_product_id')" class="mt-2" />
    </div>

    <div class="admin-form-field form-field">
        <x-input-label for="plan_stripe_price_id" :value="__('Stripe price ID')" />
        <x-text-input id="plan_stripe_price_id" name="stripe_price_id" type="text" :value="old('stripe_price_id', $plan?->stripe_price_id)" class="admin-input font-mono" placeholder="price_..." />
        <p class="admin-field-hint mt-1.5 text-xs text-zinc-500">{{ __('Required for Stripe Checkout on tenant billing.') }}</p>
        <x-input-error :messages="$errors->get('stripe_price_id')" class="mt-2" />
    </div>
</div>
