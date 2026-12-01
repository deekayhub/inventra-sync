<x-admin-layout :title="__('Notifications')">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="admin-eyebrow text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-500">{{ __('Inbox') }}</p>
                <h1 class="admin-title mt-2 text-2xl font-semibold tracking-tight text-zinc-950 sm:text-[28px]">{{ __('Notifications') }}</h1>
                <p class="admin-subtitle mt-2 text-sm leading-6 text-zinc-500">{{ __('All your notifications in one place.') }}</p>
            </div>

            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('central.notifications.read-all') }}">
                    @csrf
                    <x-secondary-button type="submit">{{ __('Mark all as read') }}</x-secondary-button>
                </form>
            @endif
        </div>
    </x-slot>

    <section class="admin-panel overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm">
        @forelse ($notifications as $notification)
            @php
                $data = $notification->data;
                $title = $data['title'] ?? $data['message'] ?? __('Notification');
                $body = $data['body'] ?? $data['description'] ?? null;
                $url = $data['url'] ?? $data['action_url'] ?? null;
            @endphp
            <article @class([
                'border-b border-zinc-100 px-5 py-4 last:border-b-0',
                'bg-zinc-50/70' => $notification->read_at === null,
            ])>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            @if ($notification->read_at === null)
                                <span class="inline-flex h-2 w-2 rounded-full bg-zinc-900" aria-hidden="true"></span>
                                <span class="sr-only">{{ __('Unread') }}</span>
                            @endif
                            @if ($url)
                                <a href="{{ $url }}" class="text-sm font-semibold text-zinc-900 hover:underline">{{ $title }}</a>
                            @else
                                <h2 class="text-sm font-semibold text-zinc-900">{{ $title }}</h2>
                            @endif
                        </div>
                        @if ($body)
                            <p class="mt-1 text-sm text-zinc-600">{{ $body }}</p>
                        @endif
                        <p class="mt-2 text-xs text-zinc-500">{{ $notification->created_at?->format('M j, Y g:i A') }} · {{ $notification->created_at?->diffForHumans() }}</p>
                    </div>

                    @if ($notification->read_at === null)
                        <form method="POST" action="{{ route('central.notifications.read', $notification) }}" class="shrink-0">
                            @csrf
                            <x-secondary-button type="submit" class="!px-3 !py-1.5 !text-xs">{{ __('Mark as read') }}</x-secondary-button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="admin-empty px-5 py-12 text-center text-sm text-zinc-500">{{ __('No notifications yet.') }}</p>
        @endforelse
    </section>

    @if ($notifications->hasPages())
        <div class="admin-pagination mt-4">
            {{ $notifications->links() }}
        </div>
    @endif
</x-admin-layout>
