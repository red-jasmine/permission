<?php

namespace RedJasmine\Permission\Models;

use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

class Role extends SpatieRole
{
    /**
     * Finds a role based on an array of parameters.
     * 重写以支持多态 team
     *
     * @return RoleContract|Role|null
     */
    protected static function findByParam(array $params = []): ?RoleContract
    {
        $query = static::query();

        $registrar = app(PermissionRegistrar::class);

        if ($registrar->teams) {
            // 支持多态 team：使用 team_type 和 team_id
            $team = static::getPermissionsTeam();
            
            $query->where(function ($q) use ($team, $params) {
                // 查询全局角色（team_type 和 team_id 为 null）
                $q->whereNull('team_type')
                  ->whereNull('team_id');
                
                // 或者查询匹配当前 team 的角色
                if ($team['type'] && $team['id']) {
                    $q->orWhere(function ($subQ) use ($team) {
                        $subQ->where('team_type', $team['type'])
                             ->where('team_id', $team['id']);
                    });
                }
                
                // 如果参数中指定了 team，也查询匹配的角色
                if (isset($params['team_type']) && isset($params['team_id'])) {
                    $q->orWhere(function ($subQ) use ($params) {
                        $subQ->where('team_type', $params['team_type'])
                             ->where('team_id', $params['team_id']);
                    });
                    unset($params['team_type'], $params['team_id']);
                }
            });
        }

        foreach ($params as $key => $value) {
            $query->where($key, $value);
        }

        return $query->first();
    }

    /**
     * 获取权限团队信息（多态支持）
     * 
     * @return array{type: string, id: string}
     */
    protected static function getPermissionsTeam(): array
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
        
        // 返回空字符串表示全局角色
        return ['type' => '', 'id' => ''];
    }

    /**
     * @return RoleContract|Role
     *
     * @throws \Spatie\Permission\Exceptions\RoleAlreadyExists
     */
    public static function create(array $attributes = [])
    {
        $attributes['guard_name'] ??= \Spatie\Permission\Guard::getDefaultName(static::class);

        $params = ['name' => $attributes['name'], 'guard_name' => $attributes['guard_name']];

        $registrar = app(PermissionRegistrar::class);

        if ($registrar->teams) {
            // 支持多态 team
            if (isset($attributes['team_type']) && isset($attributes['team_id'])) {
                $params['team_type'] = $attributes['team_type'];
                $params['team_id'] = $attributes['team_id'];
            } else {
                $team = static::getPermissionsTeam();
                if ($team['type'] && $team['id']) {
                    $attributes['team_type'] = $team['type'];
                    $attributes['team_id'] = $team['id'];
                } else {
                    // 全局角色，使用 null
                    $attributes['team_type'] = null;
                    $attributes['team_id'] = null;
                }
            }
        }

        if (static::findByParam($params)) {
            throw \Spatie\Permission\Exceptions\RoleAlreadyExists::create($attributes['name'], $attributes['guard_name']);
        }

        return static::query()->create($attributes);
    }

    /**
     * Find or create role by its name (and optionally guardName).
     *
     * @return RoleContract|Role
     */
    public static function findOrCreate(string $name, ?string $guardName = null): RoleContract
    {
        $guardName ??= \Spatie\Permission\Guard::getDefaultName(static::class);

        $attributes = ['name' => $name, 'guard_name' => $guardName];

        $role = static::findByParam($attributes);

        if (! $role) {
            $registrar = app(PermissionRegistrar::class);
            if ($registrar->teams) {
                $team = static::getPermissionsTeam();
                if ($team['type'] && $team['id']) {
                    $attributes['team_type'] = $team['type'];
                    $attributes['team_id'] = $team['id'];
                } else {
                    // 全局角色，使用 null
                    $attributes['team_type'] = null;
                    $attributes['team_id'] = null;
                }
            }

            return static::query()->create($attributes);
        }

        return $role;
    }
}
