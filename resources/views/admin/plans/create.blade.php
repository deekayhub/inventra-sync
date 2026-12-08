<x-admin-layout :title="__('New plan')">
    <x-slot name="header">
        <div class="min-w-0">
            <p class="admin-eyebrow text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-500">{{ __('Billing') }}</p>
            <h1 class="admin-title mt-2 text-2xl font-semibold tracking-tight text-zinc-950 sm:text-[28px]">{{ __('Create Plan') }}</h1>
            <p class="admin-subtitle mt-2 max-w-2xl text-sm leading-6 text-zinc-500">{{ __('Create a subscription plan with product limits and Stripe price mapping.') }}</p>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('admin.plans.store') }}" class="admin-form max-w-5xl rounded-xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6">
        @csrf

        <div class="mb-5">
            <h2 class="admin-panel-title text-sm font-semibold tracking-tight text-zinc-950">{{ __('Plan details') }}</h2>
            <p class="admin-panel-subtitle mt-1 text-xs leading-5 text-zinc-500">{{ __('These details appear in admin and on the public pricing section (active plans).') }}</p>
        </div>

        @include('admin.plans._form')

        <div class="admin-actions mt-8 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-zinc-200 pt-6">
            <button type="submit" class="admin-button btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('Create Plan') }}
            </button>
            <a href="{{ route('admin.plans.index') }}" class="admin-button admin-button--quiet btn-quiet">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-admin-layout>
