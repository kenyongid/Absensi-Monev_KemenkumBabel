<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    protected function authenticate($request, array $guards)
    {
        parent::authenticate($request, $guards);
        $user = $request->user();
        if ($request->hasSession() && $user?->access_version && !$user->disabled_at
            && \Illuminate\Support\Facades\Auth::guard('web')->viaRemember()) {
            $request->session()->put('account_access_version', $user->access_version);
        }
        $staleSession = $request->hasSession() && $user?->access_version
            && $user->access_version !== $request->session()->get('account_access_version');
        if ($user?->disabled_at || $staleSession) {
            if ($request->hasSession()) {
                \Illuminate\Support\Facades\Auth::guard('web')->logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            $this->unauthenticated($request, $guards);
        }
    }
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('login');
    }
}
