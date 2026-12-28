<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DocumentPolicy
{
    // IDs fijados por la migración de roles.
    public const USER = 1, HEAD = 2, MANAGER = 3, ADMIN = 4;

    public function __construct(public readonly int $actor, public readonly int $role, public readonly array $areas)
    {
    }

    public static function forUser(User $user): self
    {
        $role = $user->active ? (int) $user->role_id : 0;
        $areas = DB::table('areas')->where('active', true);
        if ($role === self::MANAGER) {
            $areas->whereIn('id', DB::table('area_manager')->where('user_id', $user->id)->select('area_id'));
        } elseif (in_array($role, [self::USER, self::HEAD], true)) {
            $areas->where('id', $user->area_id);
        } else {
            $areas->whereRaw('1=0');
        }

        return new self($user->id, $role, $areas->orderBy('name')->pluck('name', 'id')->all());
    }

    public function canUpload(?int $area): bool
    {
        return match ($this->role) {
            self::ADMIN => $area === null,
            self::USER, self::HEAD, self::MANAGER => $area !== null && isset($this->areas[$area]),
            default => false,
        };
    }

    public function ownRoles(): array
    {
        return match ($this->role) {
            self::USER => [1],
            self::HEAD => [1, 2],
            default => [],
        };
    }

    public function sharedRoles(bool $delete): array
    {
        return match ($this->role) {
            self::HEAD => $delete ? [] : [1],
            self::MANAGER => [1, 2, 3],
            default => [],
        };
    }

    public function documents(bool $delete = false): Builder
    {
        $query = DB::table('documents')->whereNull('deleted_at');
        if ($this->role === self::ADMIN) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($delete) {
            $q->where(function (Builder $own) {
                $own->where('user_id', $this->actor)->whereIn('owner_role_id', $this->ownRoles());
            })->orWhere(function (Builder $shared) use ($delete) {
                $shared->whereIn('area_id', array_keys($this->areas))
                    ->whereIn('owner_role_id', $this->sharedRoles($delete));
            });
        });
    }
}
