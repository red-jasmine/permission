<?php

namespace RedJasmine\Permission;

use BackedEnum;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\Contracts\Role;
use Spatie\Permission\Events\RoleAttached;
use Spatie\Permission\PermissionRegistrar;
use function get_class;

trait HasRoles
{
    use \Spatie\Permission\Traits\HasRoles;

    /**
     * 获取权限团队的 ID（兼容旧版本）
     * 
     * @return int
     * @deprecated 使用 getPermissionsTeam() 替代
     */
    public function getPermissionsTeamId() : int
    {
        $team = $this->getPermissionsTeam();
        return $team['id'] ?? 0;
    }

    /**
     * 获取权限团队信息（多态支持）
     * 
     * @return array{type: string, id: string}
     */
    public function getPermissionsTeam() : array
    {
        if (function_exists('getPermissionsTeam')) {
            $team = getPermissionsTeam();
            if (is_array($team) && isset($team['type']) && isset($team['id'])) {
                return [
                    'type' => (string) $team['type'],
                    'id' => (string) $team['id'],
                ];
            }
        }
        
        // 兼容旧版本
        if (function_exists('getPermissionsTeamId')) {
            $teamId = getPermissionsTeamId();
            if ($teamId) {
                return [
                    'type' => '',
                    'id' => (string) $teamId,
                ];
            }
        }
        
        // 返回空字符串表示全局角色（因为主键不能包含 null）
        return ['type' => '', 'id' => ''];
    }

    public function roles() : BelongsToMany
    {
        $relation = $this->morphToMany(
            config('permission.models.role'),
            'model',
            config('permission.table_names.model_has_roles'),
            config('permission.column_names.model_morph_key'),
            app(PermissionRegistrar::class)->pivotRole
        );

        if (!app(PermissionRegistrar::class)->teams) {
            return $relation;
        }

        $team = $this->getPermissionsTeam();
        $relation->withPivot(['team_type', 'team_id']);

        // 多态 team 查询：匹配 pivot 表中的 team_type 和 team_id
        // 注意：全局角色使用空字符串 '' 而不是 null（因为主键不能包含 null）
        if ($team['type'] && $team['id']) {
            // 查询匹配当前 team 的角色，或者全局角色（pivot 中 team 为空字符串）
            return $relation->where(function ($query) use ($team) {
                $query->where(function ($q) use ($team) {
                    // 匹配当前 team
                    $q->wherePivot('team_type', $team['type'])
                      ->wherePivot('team_id', $team['id']);
                })->orWhere(function ($q) {
                    // 或者全局角色（pivot 中 team 为空字符串）
                    $q->wherePivot('team_type', '')
                      ->wherePivot('team_id', '');
                });
            });
        } else {
            // 如果没有 team，只查询全局角色（pivot 中 team 为空字符串）
            return $relation->wherePivot('team_type', '')
                           ->wherePivot('team_id', '');
        }
    }

    /**
     * Assign the given role to the model.
     *
     * @param  string|int|array|Role|Collection|BackedEnum  ...$roles
     *
     * @return $this
     */
    public function assignRole(...$roles)
    {
        $roles = $this->collectRoles($roles);

        $model     = $this->getModel();
        $team = $this->getPermissionsTeam();
        // 如果没有 team，使用空字符串（因为主键不能包含 null）
        $teamPivot = app(PermissionRegistrar::class)->teams && !is_a($this, Permission::class) ?
            [
                'team_type' => $team['type'] ?? '',
                'team_id' => $team['id'] ?? '',
            ] : [];

        if ($model->exists) {
            if (app(PermissionRegistrar::class)->teams) {
                // explicit reload in case team has been changed since last load
                $this->load('roles');
            }

            $currentRoles = $this->roles->map(fn($role) => $role->getKey())->toArray();

            $this->roles()->attach(array_diff($roles, $currentRoles), $teamPivot);
            $model->unsetRelation('roles');
        } else {
            $class = get_class($model);
            $saved = false;

            $class::saved(
                function ($object) use ($roles, $model, $teamPivot, &$saved) {
                    if ($saved || $model->getKey() != $object->getKey()) {
                        return;
                    }
                    $model->roles()->attach($roles, $teamPivot);
                    $model->unsetRelation('roles');
                    $saved = true;
                }
            );
        }

        if (is_a($this, Permission::class)) {
            $this->forgetCachedPermissions();
        }

        if (config('permission.events_enabled')) {
            event(new RoleAttached($this->getModel(), $roles));
        }

        return $this;
    }
}