<?php

namespace RedJasmine\Permission;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use RedJasmine\Support\Domain\Policies\HasDefaultPolicy;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    use HandlesAuthorization;

    use HasDefaultPolicy;

    public static function getModel() : string
    {
        return Role::class;
    }
}
