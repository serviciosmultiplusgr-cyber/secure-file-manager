<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SessionAudit
{
    public static function write(Request $request, string $action, ?User $user, ?string $email = null): void
    {
        DB::table('audit_logs')->insert([
            'created_at' => now('UTC')->format('Y-m-d H:i:s.u'),
            'action' => $action,
            'user_id' => $user?->id,
            'user_snapshot' => $user ? "{$user->name} <{$user->email}>" : ($email ?: 'Cuenta no identificada'),
            'role_snapshot' => $user ? DB::table('roles')->where('id', $user->role_id)->value('slug') : null,
            'area_id' => $user?->area_id,
            'area_snapshot' => $user?->area_id ? DB::table('areas')->where('id', $user->area_id)->value('name') : null,
            'ip_address' => $request->ip(),
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }
}
