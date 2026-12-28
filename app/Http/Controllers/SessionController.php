<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SessionAccess;
use App\Services\SessionAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

final class SessionController
{
    // Hash de un valor aleatorio descartado. Iguala el trabajo cuando no existe la cuenta.
    private const DUMMY_HASH = '$2y$12$uTy0FB4KABRd/2FFqn.36eehUuL9C7gs/zR6Vi/WtoGgBeQ76QEJC';

    public function css()
    {
        return response()->file(resource_path('css/sfm.css'), ['Content-Type' => 'text/css; charset=UTF-8']);
    }

    public function index(Request $request)
    {
        return SessionAccess::current($request) ? redirect('/panel') : view('sfm.login');
    }

    public function login(Request $request)
    {
        if (SessionAccess::current($request)) {
            return redirect('/panel');
        }
        $raw = $request->input('email');
        $email = is_string($raw) ? strtolower(trim($raw)) : '';
        $valid = Validator::make(['email' => $email], ['email' => 'required|email:filter|max:255'])->passes();
        $ipKey = 'sfm:ip:'.$request->ip();
        $key = 'sfm:login:'.hash('sha256', $email.'|'.$ipKey);
        $user = $valid ? User::query()->where('email', $email)->first() : null;
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            SessionAudit::write($request, 'login_failed', $user, $valid ? $email : null);
            $wait = max(1, RateLimiter::availableIn($key), RateLimiter::availableIn($ipKey));
            $message = "Demasiados intentos. Espera {$wait} segundos y vuelve a intentar.";
            $response = $request->expectsJson() ? response()->json(compact('message'), 429)
                : response()->view('sfm.login', compact('message'), 429);

            return $response->header('Retry-After', (string) $wait);
        }

        $password = $request->input('password');
        $ok = is_string($password) && strlen($password) <= 72 && $password !== ''
            && Hash::check($password, $user?->password ?? self::DUMMY_HASH);
        if (! $ok || ! $user?->active) {
            RateLimiter::increment($key, 60);
            RateLimiter::increment($ipKey, 60);
            SessionAudit::write($request, 'login_failed', $user, $valid ? $email : null);
            $message = 'No fue posible iniciar sesión. Verifica tus datos o contacta al administrador.';

            return $request->expectsJson() ? response()->json(compact('message'), 401)
                : redirect('/login')->withErrors(['email' => $message])->withInput(['email' => $valid ? $email : '']);
        }

        RateLimiter::clear($key);
        SessionAudit::write($request, 'login', $user);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('sfm_version', (int) $user->session_version);

        return $request->expectsJson() ? response()->json(['ok' => true]) : redirect('/panel');
    }

    public function panel(Request $request)
    {
        $user = $request->user();
        $role = DB::table('roles')->where('id', $user->role_id)->first();
        $query = DB::table('areas')->where('active', true);
        if ($role->slug === 'gerente') {
            $query->whereIn('id', DB::table('area_manager')->where('user_id', $user->id)->select('area_id'));
        } else {
            $query->where('id', $user->area_id);
        }
        $scope = $role->slug === 'admin' ? 'Todas las áreas' : ($query->orderBy('name')->pluck('name')->implode(', ') ?: 'Sin área activa');
        $data = ['name' => $user->name, 'email' => $user->email, 'role' => $role->name, 'scope' => $scope];

        return $request->expectsJson() ? response()->json($data) : view('sfm.panel', $data);
    }

    public function logout(Request $request)
    {
        try {
            SessionAudit::write($request, 'logout', $request->user());
        } finally {
            SessionAccess::clear($request);
        }

        return $request->expectsJson() ? response()->noContent() : redirect('/login')->with('success','Sesión cerrada correctamente.');
    }
}
