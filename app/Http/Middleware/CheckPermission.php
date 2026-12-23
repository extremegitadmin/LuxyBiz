<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => 'Your account is deactivated.']);
        }

        // A website customer (no role, not Super Admin) is never staff: the admin is closed to them.
        if (! $user->is_super && $user->role_id === null) {
            abort(403, 'This area is for staff only.');
        }

        if ($permissions && ! $user->hasPermission(...$permissions)) {
            abort(403, 'Your role does not have permission to open this page.');
        }

        return $next($request);
    }
}