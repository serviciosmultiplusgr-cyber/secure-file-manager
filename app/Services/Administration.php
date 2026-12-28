<?php

namespace App\Services;

use App\Http\Middleware\Administrator;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class Administration
{
    private static function lockedUser(int $id): User
    {
        $query = User::query();
        $query->lockForUpdate();

        return $query->findOrFail($id);
    }

    private static function actor(Request $request): User
    {
        $user = self::lockedUser($request->user()->id);
        abort_unless(Administrator::allowed($user)
            && (int) $user->session_version === $request->session()->get('sfm_version'), 403);

        return $user;
    }

    public static function saveUser(Request $request, array $data, ?int $id): int
    {
        $role = (int) $data['role_id'];
        $active = (bool) $data['active'];
        $areas = array_map('intval', $data['areas'] ?? []);
        $valid = match ($role) {
            1, 2 => count($areas) === 1,
            3 => count($areas) > 0,
            4 => count($areas) === 0,
            default => false,
        };
        if (! $valid) {
            throw ValidationException::withMessages(['areas' => 'Selecciona una sola área para usuario o jefe, una o más para gerente y ninguna para administrador.']);
        }
        $hash = isset($data['password']) ? Hash::make($data['password']) : null;

        return DB::transaction(function () use ($request, $data, $id, $role, $active, $areas, $hash) {
            $actor = self::actor($request);
            $old = $id === null ? null : self::lockedUser($id);
            if ($id === (int) $actor->id && (! $active || $role !== (int) $actor->role_id)) {
                throw ValidationException::withMessages(['role_id' => 'No puedes desactivar tu cuenta ni cambiar tu propio rol.']);
            }
            $names = DB::table('areas')->whereIn('id', $areas)->where('active', true)
                ->orderBy('id')->lockForUpdate()->pluck('name');
            if ($names->count() !== count($areas)) {
                throw ValidationException::withMessages(['areas' => 'Selecciona únicamente áreas activas y sin repetir.']);
            }
            $values = [
                'name' => $data['name'], 'email' => $data['email'], 'role_id' => $role,
                'area_id' => in_array($role, [1, 2], true) ? $areas[0] : null,
                'active' => $active, 'updated_at' => now(),
            ];
            if ($hash !== null) {
                $values['password'] = $hash;
                $values['remember_token'] = null;
            }
            if ($old) {
                // La FK compuesta exige retirar las asignaciones antes de cambiar el rol.
                DB::table('area_manager')->where('user_id', $id)->delete();
                if ($old->email !== $values['email']) {
                    $values['email_verified_at'] = null;
                }
                if (! $active && $old->active) {
                    SessionAccess::deactivate($id);
                } elseif ($hash !== null) {
                    $values['session_version'] = DB::raw('session_version + 1');
                    DB::table('sessions')->where('user_id', $id)->delete();
                }
                DB::table('users')->where('id', $id)->update($values);
            } else {
                $id = DB::table('users')->insertGetId($values + ['created_at' => now()]);
            }
            if ($role === 3) {
                foreach ($areas as $area) {
                    DB::table('area_manager')->insert(['user_id' => $id, 'area_id' => $area]);
                }
            }
            $roleName = DB::table('roles')->where('id', $role)->value('name');
            $subject = "#$id ".$values['name'].' <'.$values['email'].'> · '.$roleName.' · '.
                ($names->implode(', ') ?: 'Sin área').' · '.($active ? 'Activo' : 'Inactivo');
            SessionAudit::write($request, $old ? 'user_updated' : 'user_created', $actor, subject: $subject);
            if ($old && (bool) $old->active !== $active) {
                SessionAudit::write($request, $active ? 'user_enabled' : 'user_disabled', $actor, subject: $subject);
            }
            if ($old && $hash !== null) {
                SessionAudit::write($request, 'password_reset', $actor, subject: $subject);
            }

            return $id;
        }, 3);
    }

    public static function saveArea(Request $request, array $data, ?int $id): int
    {
        return DB::transaction(function () use ($request, $data, $id) {
            $actor = self::actor($request);
            $active = (bool) $data['active'];
            $values = ['name' => $data['name'], 'active' => $active, 'updated_at' => now()];
            if ($id !== null) {
                $old = DB::table('areas')->where('id', $id)->lockForUpdate()->first();
                abort_unless($old, 404);
                if (! $active && (DB::table('users')->where('area_id', $id)->where('active', true)->exists()
                    || DB::table('area_manager as m')->join('users as u', 'u.id', '=', 'm.user_id')
                        ->where('m.area_id', $id)->where('u.active', true)->exists())) {
                    throw ValidationException::withMessages(['active' => 'Reasigna primero los usuarios y gerentes activos de esta área.']);
                }
                DB::table('areas')->where('id', $id)->update($values);
                $action = (bool) $old->active === $active ? 'area_updated' : ($active ? 'area_enabled' : 'area_disabled');
            } else {
                $id = DB::table('areas')->insertGetId($values + ['created_at' => now()]);
                $action = 'area_created';
            }
            $subject = "#$id ".$values['name'].' · '.($active ? 'Activa' : 'Inactiva');
            SessionAudit::write($request, $action, $actor, subject: $subject);

            return $id;
        }, 3);
    }
}
