<x-app-layout :title="__('Billing')">
    @php
        $plan = $summary['plan'] ?? null;
        $subscription = $summary['subscription'] ?? [];
        $usage = $summary['usage'] ?? [];
        $billing = $summary['billing'] ?? [];
        $status = $subscription['status'] ?? 'none';
        $statusClasses = match ($status) {
            'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'trialing' => 'bg-blue-50 text-blue-700 ring-blue-200',
            'past_due' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'canceled', 'trial_expired', 'expired', 'unpaid' => 'bg-red-50 text-red-700 ring-red-200',
            default => 'bg-gray-100 text-gray-700 ring-gray-200',
        };
        $trialEnd = !empty($subscription['trial_end']) ? \Illuminate\Support\Carbon::parse($subscription['trial_end']) : null;
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('Billing') }}</p>
                <h2 class="mt-2 text-2xl font-semibold leading-tight tracking-tight text-foreground sm:text-3xl">{{ __('Plan & Billing') }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-muted-foreground">{{ __('Manage your workspace plan, trial, and subscription.') }}</p>
            </div>
            @if($canManageBilling && ($billing['portal_available'] ?? false))
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="btn-secondary">{{ __('Open Stripe Portal') }}</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if (request('checkout') === 'success')
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ __('Checkout completed. Your subscription status will update after Stripe confirmation.') }}</div>
        @endif
        @if (request('checkout') === 'cancel')
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('Checkout was canceled. Your current plan was not changed.') }}</div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Current plan') }}</p>
                <div class="mt-2 flex items-center gap-2">
                    <p class="text-xl font-semibold text-gray-900">{{ $plan['name'] ?? __('No plan selected') }}</p>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $statusClasses }}">{{ str($status)->replace('_', ' ')->title() }}</span>
                </div>
                <p class="mt-2 text-sm text-gray-600">{{ $plan ? '$'.number_format((float) $plan['monthly_price'], 2).' / month' : __('Choose a plan to get started.') }}</p>
                <p class="mt-1 text-sm text-gray-500">{{ $plan ? number_format((int) $plan['product_limit']).' product limit' : '—' }}</p>
                @if(($subscription['on_grace_period'] ?? false) && !empty($subscription['current_period_end']))
                    <p class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ __('Cancellation scheduled. Access remains until') }} {{ \Illuminate\Support\Carbon::parse($subscription['current_period_end'])->toDayDateTimeString() }}.</p>
                @endif
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Trial') }}</p>
                @if($trialEnd)
                    <p class="mt-2 text-xl font-semibold text-gray-900">{{ $trialEnd->isFuture() ? __('Trial active') : __('Trial ended') }}</p>
                    <p class="mt-2 text-sm text-gray-600">{{ __('Ends:') }} {{ $trialEnd->format('M j, Y') }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Days left:') }} <span class="{{ ($subscription['trial_days_remaining'] ?? 0) <= 3 ? 'font-semibold text-amber-700' : 'font-medium text-gray-900' }}">{{ $subscription['trial_days_remaining'] ?? 0 }}</span></p>
                @else
                    <p class="mt-2 text-xl font-semibold text-gray-900">{{ __('No trial') }}</p>
                    <p class="mt-2 text-sm text-gray-600">{{ __('No trial period is active for this workspace.') }}</p>
                @endif
                @if($status === 'trial_expired')
                    <p class="mt-3 rounded-md bg-red-50 px-3 py-2 text-xs text-red-800">{{ __('Your trial has ended. Select a plan and complete payment to continue.') }}</p>
                @endif
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Product usage') }}</p>
                <p class="mt-2 text-xl font-semibold text-gray-900">{{ $usage['used'] ?? 0 }} / {{ $usage['limit'] ?? 0 }}</p>
                <div class="mt-3 h-2 w-full rounded-full bg-gray-100">
                    <div class="h-2 rounded-full {{ ($usage['percentage'] ?? 0) >= 100 ? 'bg-red-500' : (($usage['percentage'] ?? 0) >= 80 ? 'bg-amber-500' : 'bg-gray-900') }}" style="width: {{ min(100, (float) ($usage['percentage'] ?? 0)) }}%"></div>
                </div>
                <p class="mt-2 text-sm text-gray-600">{{ $usage['remaining'] ?? 0 }} {{ __('remaining') }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Choose or change plan') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ ($billing['stripe_checkout_available'] ?? false) ? __('Stripe checkout is configured. Paid plans will redirect to Stripe.') : __('Stripe is not configured yet. Selecting a plan will apply it locally for trial/testing.') }}</p>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
                @foreach($plans as $p)
                    @php $isCurrent = (int) ($plan['id'] ?? 0) === $p->id; @endphp
                    <div class="rounded-xl border {{ $isCurrent ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-200' }} bg-white p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $p->name }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ $p->description ?: __('For growing workspaces.') }}</p>
                            </div>
                            @if($isCurrent)
                                <span class="rounded-full bg-gray-900 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">{{ __('Current') }}</span>
                            @endif
                        </div>
                        <p class="mt-4 text-2xl font-semibold tracking-tight text-gray-900">${{ number_format((float) $p->monthly_price, 2) }}<span class="text-sm font-medium text-gray-500">/{{ __('mo') }}</span></p>
                        <p class="mt-1 text-sm text-gray-600">{{ number_format((int) $p->product_limit) }} {{ __('products') }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ $p->trial_days }} {{ __('day trial') }}</p>

                        <div class="mt-5">
                            @if($canManageBilling)
                                @if($isCurrent)
                                    <button type="button" disabled class="inline-flex w-full items-center justify-center rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-medium text-gray-500">{{ __('Current plan') }}</button>
                                @elseif(($billing['stripe_checkout_available'] ?? false) && filled($p->stripe_price_id) && !($subscription['has_subscription'] ?? false))
                                    <form method="POST" action="{{ route('billing.checkout', $p) }}">
                                        @csrf
                                        <button type="submit" class="btn-primary w-full justify-center">{{ __('Start with this plan') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('billing.change-plan') }}">
                                        @csrf
                                        <input type="hidden" name="plan_id" value="{{ $p->id }}">
                                        <button type="submit" class="btn-secondary w-full justify-center">{{ ($subscription['has_subscription'] ?? false) ? __('Switch to this plan') : __('Select plan') }}</button>
                                    </form>
                                @endif
                            @else
                                <p class="text-xs text-gray-500">{{ __('Only users with workspace settings permission can manage billing.') }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if($canManageBilling)
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Subscription actions') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Cancel at period end or resume a pending cancellation.') }}</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        @if(($billing['can_resume'] ?? false))
                            <form method="POST" action="{{ route('billing.resume') }}">
                                @csrf
                                <button type="submit" class="btn-secondary">{{ __('Resume subscription') }}</button>
                            </form>
                        @endif
                        @if(($subscription['has_subscription'] ?? false) && !($subscription['cancel_at_period_end'] ?? false))
                            <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('{{ __('Cancel subscription at period end?') }}')">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-100">{{ __('Cancel at period end') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Billing access') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Workspace access depends on trial or subscription status.') }}</p>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-4"><dt class="text-gray-500">{{ __('Status') }}</dt><dd class="font-medium text-gray-900">{{ str($status)->replace('_',' ')->title() }}</dd></div>
                        <div class="flex items-center justify-between gap-4"><dt class="text-gray-500">{{ __('Has Stripe subscription') }}</dt><dd class="font-medium text-gray-900">{{ ($subscription['has_subscription'] ?? false) ? __('Yes') : __('No') }}</dd></div>
                        <div class="flex items-center justify-between gap-4"><dt class="text-gray-500">{{ __('Stripe checkout configured') }}</dt><dd class="font-medium text-gray-900">{{ ($billing['stripe_checkout_available'] ?? false) ? __('Yes') : __('No') }}</dd></div>
                    </dl>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
