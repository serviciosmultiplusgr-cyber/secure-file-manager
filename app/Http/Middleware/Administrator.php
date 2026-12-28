<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

final class Administrator
{
    public static function allowed(User $user): bool
    {
        return $user->active && (int) $user->role_id === 4;
    }

    public function handle(Request $request, Closure $next)
    {
        if (! self::allowed($request->user())) {
            $message = 'Solo el administrador tiene acceso a esta sección.';

            return $request->expectsJson() ? response()->json(compact('message'), 403)
                : response()->view('sfm.unavailable', compact('message'), 403);
        }

        return $next($request);
    }
}
