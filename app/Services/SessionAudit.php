<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SessionAudit
{
    public static function write(Request $request, string $action, ?User $user, ?string $email = null, ?object $document = null, ?string $target = null, ?string $subject = null): void
    {
        $area = $document ? $document->area_id : $user?->area_id;
        DB::table('audit_logs')->insert([
            'created_at' => now('UTC')->format('Y-m-d H:i:s.u'),
            'action' => $action,
            'admin_subject' => $subject,
            'user_id' => $user?->id,
            'user_snapshot' => $user ? "{$user->name} <{$user->email}>" : ($email ?: 'Cuenta no identificada'),
            'role_snapshot' => $user ? DB::table('roles')->where('id', $user->role_id)->value('slug') : null,
            'document_id' => $document->id ?? $target,
            'file_snapshot' => $document->original_name ?? null,
            'area_id' => $area,
            'area_snapshot' => $area ? DB::table('areas')->where('id', $area)->value('name') : null,
            'ip_address' => $request->ip(),
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }
}
