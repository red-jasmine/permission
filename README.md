# Red Jasmine Permission Package

这是一个基于 `spatie/laravel-permission` 的全局权限系统包。

## 安装

```bash
composer require red-jasmine/permission
```

## 功能

- 基于 `spatie/laravel-permission:^6.0` 构建
- 包含权限系统的数据库迁移文件
- 提供全局的权限管理功能

## 迁移文件

包中包含以下迁移文件：

- `2025_01_01_000010_create_permission_tables.php` - 创建权限系统所需的表结构

## 配置

此包依赖于 `spatie/laravel-permission` 的配置文件。使用前请确保已发布并配置相关配置文件。

```bash
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

## 使用

在需要使用权限功能的包中，添加此包作为依赖：

```json
{
    "require": {
        "red-jasmine/permission": "1.0.x-dev"
    }
}
```

## 依赖

- `spatie/laravel-permission: ^6.0`
