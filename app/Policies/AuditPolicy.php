<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class AuditPolicy
{
    public static function allowed(User $user): bool
    {
        return $user->active && in_array((int) $user->role_id, [3, 4], true);
    }

    public static function visible(User $user): Builder
    {
        abort_unless(self::allowed($user), 403);
        $logs = DB::table('audit_logs');
        if ((int) $user->role_id === 4) {
            return $logs;
        }

        // El área y el rol del evento son históricos. Las asignaciones son actuales.
        $areas = DB::table('area_manager as m')
            ->join('areas as a', 'a.id', '=', 'm.area_id')
            ->where('m.user_id', $user->id)->where('a.active', true)->select('m.area_id');

        return $logs->where(function (Builder $scope) use ($user, $areas) {
            $scope->where('user_id', $user->id)
                ->orWhere(function (Builder $team) use ($areas) {
                    $team->whereIn('area_id', $areas)->whereIn('role_snapshot', ['usuario', 'jefe']);
                });
        });
    }
}
