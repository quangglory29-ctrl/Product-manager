<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Xóa cache quyền của Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Tạo permissions
        $permissions = [
            'view products',
            'create product',
            'update product',
            'delete product',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
            ]);
        }

        // Tạo roles
        $admin = Role::firstOrCreate([
            'name' => 'Admin',
        ]);

        $manager = Role::firstOrCreate([
            'name' => 'Manager',
        ]);

        $user = Role::firstOrCreate([
            'name' => 'User',
        ]);

        // Gán quyền cho từng role

        // Admin có tất cả quyền
        $admin->syncPermissions([
            'view products',
            'create product',
            'update product',
            'delete product',
        ]);

        // Manager được xem, tạo, sửa
        $manager->syncPermissions([
            'view products',
            'create product',
            'update product',
        ]);

        // User chỉ được xem
        $user->syncPermissions([
            'view products',
        ]);

        // Xóa cache lại lần nữa sau khi seed
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}