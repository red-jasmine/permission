<?php

namespace RedJasmine\Permission;

use Illuminate\Support\Facades\Gate;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Spatie\Permission\Models\Role;

class PermissionPackageServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package) : void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('red-jasmine-permission')
            ->hasMigrations([
                '2025_01_01_000010_create_permission_tables',
            ])
            ->runsMigrations();

        $this->mergeConfigFrom(
            __DIR__.'/../config/permission.php',
            'permission'
        );
    }

    public function packageBooted():void
    {
      Gate::policy(Role::class, \RedJasmine\Permission\RolePolicy::class);
    }
}
