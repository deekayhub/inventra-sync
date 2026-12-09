<x-app-layout :title="__('Edit warehouse')">
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('Inventory') }}</p>
                <h2 class="mt-2 text-2xl font-semibold leading-tight tracking-tight text-foreground sm:text-3xl">{{ __('Edit warehouse') }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-muted-foreground">{{ $warehouse->name }}</p>
            </div>
            <a href="{{ route('inventory.warehouses.index') }}" class="inline-flex items-center gap-1.5 rounded-md px-2 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <x-icon name="chevron-right" class="h-3.5 w-3.5 rotate-180" />
                {{ __('Back to warehouses') }}
            </a>
        </div>
    </x-slot>

    <section class="surface-card sm:p-6">
        @include('tenant.warehouses.partials.form', [
            'action' => route('inventory.warehouses.update', $warehouse),
            'method' => 'PUT',
            'warehouse' => $warehouse,
            'submitLabel' => __('Save changes'),
        ])
    </section>
</x-app-layout>
