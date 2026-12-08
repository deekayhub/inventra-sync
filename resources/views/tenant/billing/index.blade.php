<x-app-layout :title="__('Billing')">
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('Billing') }}</p>
                <h2 class="mt-2 text-2xl font-semibold leading-tight tracking-tight text-foreground sm:text-3xl">{{ __('Subscription & Billing') }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-muted-foreground">{{ __('View your plan, usage, and manage your subscription.') }}</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-lg border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Current plan') }}</p>
                <p id="current-plan" class="mt-2 text-xl font-semibold text-gray-900">{{ __('Loading...') }}</p>
                <p class="mt-2 text-sm text-gray-600">{{ __('Status:') }} <span id="subscription-status" class="font-medium text-gray-900">{{ __('Loading...') }}</span></p>
                <p class="mt-1 text-sm text-gray-600">{{ __('Billing:') }} <span id="billing-interval">{{ __('Monthly') }}</span></p>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Trial') }}</p>
                <p id="trial-status" class="mt-2 text-xl font-semibold text-gray-900">{{ __('Loading...') }}</p>
                <p class="mt-2 text-sm text-gray-600">{{ __('Ends:') }} <span id="trial-ends">{{ __('—') }}</span></p>
                <p class="mt-1 text-sm text-gray-600">{{ __('Days remaining:') }} <span id="days-remaining">{{ __('—') }}</span></p>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Product usage') }}</p>
                <p class="mt-2 text-xl font-semibold text-gray-900"><span id="products-used">0</span> / <span id="usage-limit">0</span></p>
                <div class="mt-3 h-2 w-full rounded-full bg-gray-200">
                    <div id="usage-progress" class="h-2 rounded-full bg-primary" style="width:0%"></div>
                </div>
                <p id="usage-warning" class="mt-2 text-sm text-gray-500"></p>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Manage subscription') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Choose a plan to start a Stripe checkout (14-day trial supported by plan settings).') }}</p>
                </div>
            </div>

            <form id="checkout-form" method="POST" class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                @csrf
                <div>
                    <label for="checkout-plan-select" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Plan') }}</label>
                    <select id="checkout-plan-select" class="w-full rounded-md border-gray-300 shadow-sm" required>
                        <option value="">{{ __('Loading plans...') }}</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                    {{ __('Continue to Stripe Checkout') }}
                </button>
            </form>
            <p id="checkout-error" class="mt-2 text-sm text-red-600 hidden"></p>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Cancel subscription') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Cancellation takes effect at the end of the current billing period.') }}</p>
                </div>
                <button id="cancel-subscription-btn" type="button" class="inline-flex items-center justify-center rounded-md border border-red-300 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-100">
                    {{ __('Cancel subscription') }}
                </button>
            </div>
            <p id="cancel-message" class="mt-2 text-sm hidden"></p>
        </div>
    </div>
</x-app-layout>

@push('scripts')
<script>
    const plansUrl = @json(route('api.billing.plans'));
    const billingShowUrl = @json(route('billing.show'));
    const cancelUrl = @json(route('billing.cancel'));
    const checkoutBaseUrl = @json(url('/billing/checkout'));

    document.addEventListener('DOMContentLoaded', () => {
        fetchBillingData();
        loadPlans();
        document.getElementById('checkout-form').addEventListener('submit', handleCheckoutSubmit);
        document.getElementById('cancel-subscription-btn').addEventListener('click', handleCancel);
    });

    async function fetchBillingData() {
        try {
            const response = await fetch(billingShowUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const data = await response.json();
            if (data.success) updateBillingUI(data.data);
        } catch (error) {
            console.error('Failed to fetch billing data:', error);
        }
    }

    function updateBillingUI(data) {
        document.getElementById('current-plan').textContent = data.plan?.name || 'No plan';
        const statusMap = { trialing: 'Trialing', active: 'Active', past_due: 'Past Due', incomplete: 'Incomplete', unpaid: 'Unpaid', canceled: 'Canceled', expired: 'Expired', none: 'No subscription' };
        const status = data.subscription?.status || 'none';
        document.getElementById('subscription-status').textContent = statusMap[status] || status;
        document.getElementById('billing-interval').textContent = data.subscription?.interval || 'Monthly';

        const limit = Number(data.plan?.product_limit || 0);
        const used = Number(data.products_count ?? data.subscription?.products_count ?? 0);
        document.getElementById('products-used').textContent = used;
        document.getElementById('usage-limit').textContent = limit;
        const percent = limit > 0 ? Math.min((used / limit) * 100, 100) : 0;
        document.getElementById('usage-progress').style.width = percent + '%';

        const warning = document.getElementById('usage-warning');
        warning.className = 'mt-2 text-sm text-gray-500';
        warning.textContent = '';
        if (limit > 0 && used >= limit) {
            warning.textContent = 'Product limit reached. Upgrade your plan to add more products.';
            warning.className = 'mt-2 text-sm text-red-600';
        } else if (limit > 0 && used >= limit * 0.8) {
            warning.textContent = 'You are nearing your product limit.';
            warning.className = 'mt-2 text-sm text-amber-600';
        }

        if (data.subscription?.trial_end) {
            const trialEnd = new Date(data.subscription.trial_end);
            const days = Math.ceil((trialEnd - new Date()) / (1000 * 60 * 60 * 24));
            document.getElementById('trial-status').textContent = days > 0 ? 'On trial' : 'Trial ended';
            document.getElementById('trial-ends').textContent = trialEnd.toLocaleDateString();
            document.getElementById('days-remaining').textContent = days > 0 ? `${days} day(s)` : '0';
        } else {
            document.getElementById('trial-status').textContent = 'No active trial';
            document.getElementById('trial-ends').textContent = '—';
            document.getElementById('days-remaining').textContent = '—';
        }
    }

    async function loadPlans() {
        const select = document.getElementById('checkout-plan-select');
        try {
            const response = await fetch(plansUrl, { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            const plans = data.plans || [];
            select.innerHTML = '<option value="">{{ __('Select a plan') }}</option>';
            plans.forEach((plan) => {
                const option = document.createElement('option');
                option.value = plan.id;
                option.dataset.name = plan.name;
                option.textContent = `${plan.name} - ${plan.monthly_price}/month`;
                select.appendChild(option);
            });
            if (plans.length === 0) {
                select.innerHTML = '<option value="">{{ __('No active plans available') }}</option>';
            }
        } catch (error) {
            console.error('Failed to load plans:', error);
            select.innerHTML = '<option value="">{{ __('Unable to load plans') }}</option>';
        }
    }

    function handleCheckoutSubmit(event) {
        event.preventDefault();
        const select = document.getElementById('checkout-plan-select');
        const planId = select.value;
        const errorEl = document.getElementById('checkout-error');
        errorEl.classList.add('hidden');
        errorEl.textContent = '';
        if (!planId) {
            errorEl.textContent = 'Please select a plan.';
            errorEl.classList.remove('hidden');
            return;
        }
        // POST to existing checkout route (route model binding by plan id).
        const form = event.target;
        form.action = `${checkoutBaseUrl}/${planId}`;
        form.submit();
    }

    async function handleCancel() {
        if (!confirm('Cancel subscription at the end of the current billing period?')) return;
        const msg = document.getElementById('cancel-message');
        msg.className = 'mt-2 text-sm hidden';
        msg.textContent = '';
        try {
            const response = await fetch(cancelUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token())
                },
                body: JSON.stringify({})
            });
            const data = await response.json();
            msg.textContent = data.message || (data.success ? 'Subscription canceled.' : 'Unable to cancel subscription.');
            msg.className = `mt-2 text-sm ${data.success ? 'text-green-700' : 'text-red-600'}`;
            msg.classList.remove('hidden');
            if (data.success) fetchBillingData();
        } catch (error) {
            console.error(error);
            msg.textContent = 'An error occurred while canceling the subscription.';
            msg.className = 'mt-2 text-sm text-red-600';
            msg.classList.remove('hidden');
        }
    }
</script>
@endpush
