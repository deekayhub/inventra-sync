<x-admin-layout :title="__('Edit plan')">
    <x-slot name="header">
        <div class="min-w-0">
            <p class="admin-eyebrow text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-500">{{ __('Billing') }}</p>
            <h1 class="admin-title mt-2 text-2xl font-semibold tracking-tight text-zinc-950 sm:text-[28px]">{{ __('Edit Plan') }}</h1>
            <p class="admin-subtitle mt-2 max-w-2xl text-sm leading-6 text-zinc-500">{{ __('Update pricing, limits, and Stripe mapping. Changes affect future checkouts and plan displays.') }}</p>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="admin-form max-w-5xl rounded-xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6">
        @csrf
        @method('PUT')

        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="admin-panel-title text-sm font-semibold tracking-tight text-zinc-950">{{ __('Plan details') }}</h2>
                <p class="admin-panel-subtitle mt-1 text-xs leading-5 text-zinc-500">{{ __('Keep slug and Stripe IDs consistent with your Stripe catalog.') }}</p>
            </div>
            <span class="inline-flex rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-medium text-zinc-600">{{ $plan->slug }}</span>
        </div>

        @include('admin.plans._form', ['plan' => $plan])

        <div class="admin-actions mt-8 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-zinc-200 pt-6">
            <button type="submit" class="admin-button btn-primary">{{ __('Save Changes') }}</button>
            <a href="{{ route('admin.plans.index') }}" class="admin-button admin-button--quiet btn-quiet">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-admin-layout>
