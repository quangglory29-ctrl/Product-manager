<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SetupAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:setup-admin {email} {password}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup roles, permissions and create an admin user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        $password = $this->argument('password');

        $this->info('Starting setup...');

        // 1. Clear cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Create Permissions
        $permissions = [
            'view products',
            'create product',
            'update product',
            'delete product',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
            $this->line("Created/Checked permission: {$permission}");
        }

        // 3. Create Roles
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $managerRole = Role::firstOrCreate(['name' => 'Manager']);
        $userRole = Role::firstOrCreate(['name' => 'User']);

        $this->line('Roles created/checked.');

        // 4. Assign permissions to roles
        $adminRole->syncPermissions(Permission::all());
        $managerRole->syncPermissions(['view products', 'create product', 'update product']);
        $userRole->syncPermissions(['view products']);

        $this->line('Permissions synced to roles.');

        // 5. Create or update Admin User
        $user = User::firstOrNew(['email' => $email]);
        $isNewUser = ! $user->exists;

        $payload = [
            'password' => Hash::make($password),
            'is_admin' => true,
            'email_verified_at' => now(),
        ];

        if ($isNewUser) {
            $payload = array_merge($payload, [
                'name' => 'Administrator',
                'first_name' => 'System',
                'last_name' => 'Admin',
            ]);
        }

        $user->forceFill($payload);
        $user->save();

        if ($isNewUser) {
            $this->info("New Admin user created and email verified: {$email}");
        } else {
            $this->info("User {$email} updated to Admin and email verified.");
        }

        // Keep compatibility flag and role-based authorization in sync
        $user->syncRoles(['Admin']);

        $this->info('Setup completed successfully!');
    }
}
