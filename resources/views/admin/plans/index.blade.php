<x-admin-layout :title="__('Plans')">
    <x-slot name="header">
        <div class="admin-page-header-row flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <div class="min-w-0">
                <p class="admin-eyebrow text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-500">{{ __('Billing') }}</p>
                <h1 class="admin-title mt-2 text-2xl font-semibold tracking-tight text-zinc-950 sm:text-[28px]">{{ __('Plans') }}</h1>
                <p class="admin-subtitle mt-2 text-sm leading-6 text-zinc-500">{{ __('Manage subscription plans, product limits, trial days, and Stripe price mapping.') }}</p>
            </div>
            <a href="{{ route('admin.plans.create') }}" class="admin-button btn-primary shrink-0">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('New Plan') }}
            </a>
        </div>
    </x-slot>

    <section aria-label="{{ __('Plan metrics') }}" class="grid gap-4 sm:grid-cols-3">
        <article class="admin-kpi h-full rounded-xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="admin-kpi-label text-[11px] font-semibold uppercase tracking-[0.1em] text-zinc-500">{{ __('Total plans') }}</p>
            <p class="admin-kpi-value mt-3 text-[28px] font-semibold tracking-tight text-zinc-950 tabular-nums">{{ $plans->count() }}</p>
        </article>
        <article class="admin-kpi h-full rounded-xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="admin-kpi-label text-[11px] font-semibold uppercase tracking-[0.1em] text-zinc-500">{{ __('Active plans') }}</p>
            <p class="admin-kpi-value mt-3 text-[28px] font-semibold tracking-tight text-zinc-950 tabular-nums">{{ $plans->where('is_active', true)->count() }}</p>
        </article>
        <article class="admin-kpi h-full rounded-xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="admin-kpi-label text-[11px] font-semibold uppercase tracking-[0.1em] text-zinc-500">{{ __('Stripe mapped') }}</p>
            <p class="admin-kpi-value mt-3 text-[28px] font-semibold tracking-tight text-zinc-950 tabular-nums">{{ $plans->filter(fn ($plan) => filled($plan->stripe_price_id))->count() }}</p>
        </article>
    </section>

    <section class="admin-panel mt-6 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm">
        <div class="admin-panel-header flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-zinc-200 px-5 py-4">
            <div class="min-w-0">
                <h2 class="admin-panel-title text-base font-semibold tracking-tight text-zinc-950">{{ __('Plan catalog') }}</h2>
                <p class="admin-panel-subtitle mt-1 text-xs leading-5 text-zinc-500">{{ __('Plans shown here can be used on the homepage and tenant checkout.') }}</p>
            </div>
        </div>

        @if ($plans->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-medium text-zinc-900">{{ __('No plans yet') }}</p>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Create your first plan to enable pricing and subscriptions.') }}</p>
                <a href="{{ route('admin.plans.create') }}" class="admin-button btn-primary mt-4 inline-flex">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Create plan') }}
                </a>
            </div>
        @else
            <div class="admin-table-wrap overflow-x-auto">
                <table class="admin-table w-full min-w-[56rem] text-left text-sm">
                    <thead class="bg-zinc-50 text-[11px] font-semibold uppercase tracking-[0.1em] text-zinc-500">
                        <tr>
                            <th scope="col" class="admin-th px-5 py-3">{{ __('Plan') }}</th>
                            <th scope="col" class="admin-th px-5 py-3">{{ __('Price') }}</th>
                            <th scope="col" class="admin-th px-5 py-3">{{ __('Limit') }}</th>
                            <th scope="col" class="admin-th px-5 py-3">{{ __('Trial') }}</th>
                            <th scope="col" class="admin-th px-5 py-3">{{ __('Stripe') }}</th>
                            <th scope="col" class="admin-th px-5 py-3">{{ __('Status') }}</th>
                            <th scope="col" class="admin-th admin-th--right px-5 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($plans as $plan)
                            <tr class="transition-colors hover:bg-zinc-50/70">
                                <td class="admin-td px-5 py-4">
                                    <p class="admin-row-title font-semibold text-zinc-900">{{ $plan->name }}</p>
                                    <p class="admin-meta mt-0.5 font-mono text-[11px] text-zinc-500">{{ $plan->slug }}</p>
                                </td>
                                <td class="admin-td px-5 py-4 text-zinc-700">{{ strtoupper($plan->currency) }} {{ number_format((float) $plan->monthly_price, 2) }}</td>
                                <td class="admin-td px-5 py-4 text-zinc-700">{{ number_format($plan->product_limit) }} {{ __('products') }}</td>
                                <td class="admin-td px-5 py-4 text-zinc-700">{{ $plan->trial_days }} {{ __('days') }}</td>
                                <td class="admin-td px-5 py-4">
                                    @if (filled($plan->stripe_price_id))
                                        <span class="inline-flex rounded-md border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-emerald-700">{{ __('Mapped') }}</span>
                                    @else
                                        <span class="inline-flex rounded-md border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-amber-700">{{ __('Missing') }}</span>
                                    @endif
                                </td>
                                <td class="admin-td px-5 py-4">
                                    <span @class([
                                        'inline-flex rounded-md border px-2 py-1 text-[10px] font-semibold uppercase tracking-[0.08em]',
                                        'border-emerald-200 bg-emerald-50 text-emerald-700' => $plan->is_active,
                                        'border-zinc-200 bg-zinc-100 text-zinc-600' => ! $plan->is_active,
                                    ])>
                                        {{ $plan->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="admin-td admin-td--right px-5 py-4">
                                    <div class="admin-action-group flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.plans.edit', $plan) }}" class="admin-action rounded-md px-2.5 py-1.5">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" onsubmit="return confirm('{{ __('Delete or deactivate this plan?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="admin-action admin-action--danger rounded-md px-2.5 py-1.5">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-admin-layout>
