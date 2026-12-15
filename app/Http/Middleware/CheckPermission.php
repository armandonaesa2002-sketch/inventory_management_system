<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = Auth::user();

        if (!$user) {
            abort(403);
        }

        // Main Admin bypass
        if ($user->is_protected && $user->role === 'admin') {
            return $next($request);
        }

        // Check permission
        if (!$user->permissions()
            ->where('name', $permission)
            ->exists()) {
            abort(403, 'You are not authorized to perform this action.');
        }

        return $next($request);
    }
}