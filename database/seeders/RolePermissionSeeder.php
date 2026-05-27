<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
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
    }
}
