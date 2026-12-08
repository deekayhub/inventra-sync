<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the user's email address as verified.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user() ?? User::query()->findOrFail($request->route('id'));

        if (! hash_equals((string) $request->route('id'), (string) $user->getKey())) {
            abort(403);
        }

        if (! hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            abort(403);
        }

        $dashboardRoute = tenant() !== null ? 'tenant.dashboard' : 'dashboard';
        $loginRoute = tenant() !== null ? 'tenant.login' : 'login';

        if ($user->hasVerifiedEmail()) {
            if ($request->user()) {
                return redirect()->intended(route($dashboardRoute, absolute: false).'?verified=1');
            }

            return redirect()->route($loginRoute)->with('status', __('Email address already verified. Please sign in.'));
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        if ($request->user()) {
            return redirect()->intended(route($dashboardRoute, absolute: false).'?verified=1');
        }

        return redirect()->route($loginRoute)->with('status', __('Email verified. Please sign in.'));
    }
}
