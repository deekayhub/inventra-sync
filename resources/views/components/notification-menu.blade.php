@php
    $buttonClass = $context === 'tenant'
        ? 'relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line bg-white text-foreground transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary'
        : 'relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-zinc-700 text-zinc-300 transition-colors hover:bg-zinc-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-400';
    $badgeClass = $context === 'tenant'
        ? 'absolute -right-1 -top-1 inline-flex min-w-[1.125rem] items-center justify-center rounded-full bg-zinc-900 px-1 text-[10px] font-bold leading-4 text-white'
        : 'absolute -right-1 -top-1 inline-flex min-w-[1.125rem] items-center justify-center rounded-full bg-zinc-100 px-1 text-[10px] font-bold leading-4 text-zinc-900';
@endphp

<x-dropdown align="right" width="w-80" content-classes="bg-white">
    <x-slot name="trigger">
        <button type="button" :aria-expanded="open" class="{{ $buttonClass }}" aria-label="{{ __('Notifications') }}">
            <x-icon name="bell" class="h-5 w-5" />
            @if ($unreadCount > 0)
                <span class="{{ $badgeClass }}">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
            @endif
        </button>
    </x-slot>

    <x-slot name="content">
        <div class="flex items-center justify-between border-b border-line px-3 py-2.5">
            <p class="text-sm font-bold text-zinc-900">{{ __('Notifications') }}</p>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route($readAllRoute) }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-zinc-600 hover:text-zinc-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-400 rounded">
                        {{ __('Mark all read') }}
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto">
            @forelse ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $title = $data['title'] ?? $data['message'] ?? __('Notification');
                    $body = $data['body'] ?? $data['description'] ?? null;
                    $url = $data['url'] ?? $data['action_url'] ?? null;
                @endphp
                <div @class([
                    'border-b border-line px-3 py-3 last:border-b-0',
                    'bg-zinc-50' => $notification->read_at === null,
                ])>
                    <div class="flex items-start gap-2">
                        <div class="min-w-0 flex-1">
                            @if ($url)
                                <a href="{{ $url }}" class="block text-sm font-semibold text-zinc-900 hover:underline">{{ $title }}</a>
                            @else
                                <p class="text-sm font-semibold text-zinc-900">{{ $title }}</p>
                            @endif
                            @if ($body)
                                <p class="mt-0.5 text-xs text-zinc-600">{{ $body }}</p>
                            @endif
                            <p class="mt-1 text-[11px] text-zinc-500">{{ $notification->created_at?->diffForHumans() }}</p>
                        </div>
                        @if ($notification->read_at === null)
                            <form method="POST" action="{{ route($readRoute, $notification) }}">
                                @csrf
                                <button type="submit" class="shrink-0 rounded px-1.5 py-1 text-[11px] font-semibold text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-400">
                                    {{ __('Read') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-3 py-8 text-center">
                    <p class="text-sm font-medium text-zinc-600">{{ __('No notifications yet.') }}</p>
                </div>
            @endforelse
        </div>

        <div class="border-t border-line px-3 py-2.5">
            <a href="{{ route($indexRoute) }}" class="block rounded text-center text-xs font-semibold text-zinc-700 hover:text-zinc-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-400">
                {{ __('View all notifications') }}
            </a>
        </div>
    </x-slot>
</x-dropdown>