<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /**
     * Issue a short-lived, signed handoff token for another domain.
     */
    public static function issueToken(User $user, Tenant $tenant): string
    {
        $payload = implode('|', [
            $tenant->getTenantKey(),
            $user->getKey(),
            now()->addMinutes(15)->timestamp,
            Str::random(16),
        ]);

        return self::encode($payload.'|'.hash_hmac('sha256', $payload, (string) config('app.key')));
    }

    /**
     * Handle an incoming signed handoff token.
     */
    public function __invoke(string $token, Request $request): RedirectResponse
    {
        $decoded = self::decode($token);

        if ($decoded === false) {
            return $this->failedHandoff();
        }

        $parts = explode('|', $decoded);

        if (count($parts) !== 5) {
            return $this->failedHandoff();
        }

        [$tenantId, $userId, $expiresAt, $nonce, $signature] = $parts;
        $payload = implode('|', [$tenantId, $userId, $expiresAt, $nonce]);

        if (! hash_equals(hash_hmac('sha256', $payload, (string) config('app.key')), $signature)) {
            return $this->failedHandoff();
        }

        if ((int) $expiresAt < now()->timestamp) {
            return $this->failedHandoff();
        }

        $currentTenant = tenant();

        if ($currentTenant === null || (string) $currentTenant->getTenantKey() !== $tenantId) {
            return $this->failedHandoff();
        }

        $user = User::query()
            ->where('tenant_id', $tenantId)
            ->find($userId);

        if (! $user instanceof User) {
            return $this->failedHandoff();
        }

        $cacheKey = 'tenant-handoff:'.hash('sha256', $token);
        $ttl = max(1, (int) $expiresAt - now()->timestamp);

        if (! Cache::add($cacheKey, true, $ttl)) {
            // Token already consumed; if same user is already authenticated, continue.
            if (Auth::id() === $user->id && (string) $request->user()?->tenant_id === (string) $tenantId) {
                return redirect()->route('tenant.dashboard');
            }

            return $this->failedHandoff();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('tenant.dashboard');
    }

    private function failedHandoff(): RedirectResponse
    {
        $central = (string) (config('tenancy.central_domains')[0] ?? '');
        $scheme = request()->getScheme() ?: 'http';

        if ($central !== '' && request()->getHost() !== $central) {
            return redirect()->away($scheme.'://'.$central.'/login')
                ->with('status', __('Please sign in to continue.'));
        }

        return redirect()->route('login')->with('status', __('Please sign in to continue.'));
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function decode(string $value): string|false
    {
        $value = strtr($value, '-_', '+/');
        $value .= str_repeat('=', (4 - strlen($value) % 4) % 4);

        return base64_decode($value, true);
    }
}
