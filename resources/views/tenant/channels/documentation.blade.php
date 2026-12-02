<x-app-layout :title="$channel ? __(':provider documentation', ['provider' => $providerLabel]) : __(':provider setup guide', ['provider' => $providerLabel])">
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('Integrations') }}</p>
                <h2 class="mt-2 text-2xl font-semibold leading-tight tracking-tight text-foreground sm:text-3xl">
                    {{ $channel ? __(':provider documentation', ['provider' => $providerLabel]) : __(':provider setup guide', ['provider' => $providerLabel]) }}
                </h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-muted-foreground">
                    @if ($channel)
                        {{ __('Connection details and integration steps for :name.', ['name' => $channel->name]) }}
                    @else
                        {{ __('Review this guide before connecting your :provider channel.', ['provider' => $providerLabel]) }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('channels.index') }}" class="btn-secondary">{{ __('Back to channels') }}</a>
                @if ($channel)
                    <a href="{{ route('channels.listings.index', ['channel_id' => $channel->id]) }}" class="btn-secondary">{{ __('View listings') }}</a>
                @else
                    <a href="{{ route('channels.create') }}" class="btn-primary">{{ __('Connect channel') }}</a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-5">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-success/25 bg-success/10 px-4 py-3 text-sm font-medium text-success">
                {{ session('status') }}
            </div>
        @endif

        <section class="surface-card p-4 sm:p-5">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-muted-foreground">{{ __('Provider') }}</p>
                    <p class="mt-1 text-sm font-semibold text-foreground">{{ $providerLabel }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-muted-foreground">{{ __('Connection') }}</p>
                    <p class="mt-1 text-sm font-semibold text-foreground">{{ $channel?->name ?? __('Setup guide') }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-muted-foreground">{{ __('Account / URL') }}</p>
                    <p class="mt-1 break-all text-sm text-foreground">{{ $channel?->account_identifier ?? __('Available after connection') }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-muted-foreground">{{ __('Webhook URL') }}</p>
                    <p class="mt-1 break-all font-mono text-xs text-foreground">{{ $webhookUrl }}</p>
                </div>
            </div>
        </section>

        @includeIf('tenant.channels.docs.'.$provider, ['channel' => $channel, 'webhookUrl' => $webhookUrl])
    </div>
</x-app-layout>
