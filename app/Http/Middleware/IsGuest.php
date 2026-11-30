<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsGuest
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = $request->user();

            if (! $user || ! $user->is_active || $user->trashed()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $next($request);
            }

            if ($user->must_change_password) {
                return redirect()->route('password.change.edit');
            }

            return redirect()->route($user->dashboardRouteName());
        }

        return $next($request);
    }
}
