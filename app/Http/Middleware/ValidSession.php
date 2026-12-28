<?php

namespace App\Http\Middleware;

use App\Services\SessionAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ValidSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SessionAccess::current($request)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Sesión inválida.'], 401)
                : redirect('/login')->withErrors(['email' => 'Tu sesión terminó. Vuelve a ingresar.']);
        }

        return $next($request);
    }
}
