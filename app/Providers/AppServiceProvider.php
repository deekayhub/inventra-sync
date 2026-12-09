<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            $parameters = [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ];
            $expiration = Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60));

            if ($notifiable instanceof User && $notifiable->tenant_id !== null) {
                $host = $notifiable->tenant?->preferredHost();

                if ($host !== null) {
                    $scheme = request()->getScheme() ?: 'http';
                    $port = request()->getPort();

                    // Console and queued contexts have no meaningful request port,
                    // so fall back to the port configured on the application URL.
                    if ($this->app->runningInConsole()) {
                        $configuredUrl = parse_url((string) config('app.url'));

                        if (isset($configuredUrl['port'])) {
                            $scheme = $configuredUrl['scheme'] ?? $scheme;
                            $port = (int) $configuredUrl['port'];
                        }
                    }

                    $isStandardPort = ($scheme === 'https' && $port === 443)
                        || ($scheme === 'http' && $port === 80);

                    $root = $scheme.'://'.$host;

                    if ($port !== null && ! $isStandardPort) {
                        $root .= ':'.$port;
                    }

                    $previousRoot = URL::formatRoot('', '');
                    URL::forceRootUrl($root);

                    try {
                        return URL::temporarySignedRoute('tenant.verification.verify', $expiration, $parameters);
                    } finally {
                        URL::forceRootUrl($previousRoot);
                    }
                }
            }

            return URL::temporarySignedRoute('verification.verify', $expiration, $parameters);
        });

        RateLimiter::for('webhooks', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(6)
            ->by($request->ip().'|'.$request->input('email')));
        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request): Limit => Limit::perMinute(6)
            ->by($request->ip().'|'.$request->input('email')));
        RateLimiter::for('tenant-operations', fn (Request $request): Limit => Limit::perMinute(30)
            ->by((string) (tenant()?->getTenantKey() ?? 'central').'|'.$request->user()?->getKey()));

        Queue::failing(function (JobFailed $event): void {
            Log::channel((string) config('queue.failed_alert_channel', 'stack'))->error('Queue job failed', [
                'connection' => $event->connectionName,
                'job' => $event->job->resolveName(),
                'message' => $event->exception->getMessage(),
            ]);
        });
    }
}
