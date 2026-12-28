<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class SessionAccess
{
    public static function current(Request $request): ?User
    {
        $user = $request->user()?->fresh();
        if ($user && $user->active && (int) $user->session_version === $request->session()->get('sfm_version')) {
            Auth::setUser($user);

            return $user;
        }
        if ($request->session()->has('sfm_version') || $request->user()) {
            self::clear($request);
        }

        return null;
    }

    public static function clear(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    // Invocar desde la administración autorizada. El incremento evita revivir cookies al reactivar.
    public static function deactivate(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            User::query()->whereKey($userId)->update(['active' => false, 'session_version' => DB::raw('session_version + 1')]);
            DB::table('sessions')->where('user_id', $userId)->delete();
        });
    }
}
