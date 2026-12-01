<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class NotificationMenu extends Component
{
    /** @var Collection<int, DatabaseNotification> */
    public Collection $notifications;

    public int $unreadCount;

    public string $readRoute;

    public string $readAllRoute;

    public string $indexRoute;

    /**
     * @param  'central'|'tenant'  $context
     */
    public function __construct(public string $context = 'central')
    {
        $user = auth()->user();

        $this->notifications = $user
            ? $user->notifications()->latest()->limit(8)->get()
            : collect();

        $this->unreadCount = $user ? $user->unreadNotifications()->count() : 0;

        $this->readRoute = $context === 'tenant' ? 'tenant.notifications.read' : 'central.notifications.read';
        $this->readAllRoute = $context === 'tenant' ? 'tenant.notifications.read-all' : 'central.notifications.read-all';
        $this->indexRoute = $context === 'tenant' ? 'tenant.notifications.index' : 'central.notifications.index';
    }

    public function render(): View|Closure|string
    {
        return view('components.notification-menu');
    }
}
