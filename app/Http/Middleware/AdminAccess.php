<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->active, 403, 'Your staff account is disabled.');
        if ($user->role === 'owner') {
            return $next($request);
        }
        abort_if($request->is('admin/staff*', 'admin/settings*'), 403, 'Owner access required.');
        if ($user->role === 'viewer') {
            abort_unless($request->isMethod('GET') || $request->isMethod('HEAD') || $request->is('logout'), 403, 'Read-only account.');
        }
        return $next($request);
    }
}
