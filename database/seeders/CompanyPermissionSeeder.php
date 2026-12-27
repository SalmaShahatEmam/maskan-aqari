<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class CompanyPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            'company-properties' => ['index', 'show', 'create', 'edit', 'delete'],
            'company-employees' => ['index', 'show', 'create', 'edit', 'delete', 'activate'],
            'company-profile' => ['edit'],
        ];

        $allPermissionNames = [];
        foreach ($definitions as $model => $actions) {
            foreach ($actions as $action) {
                $name = "{$model}-{$action}";
                $allPermissionNames[] = $name;

                Permission::updateOrCreate(
                    [
                        'name' => $name,
                        'guard_name' => 'api',
                    ],
                    [
                        'slug' => $action,
                        'model' => $model,
                        'for_users' => 1,
                    ]
                );
            }
        }

        $ownerRole = Role::updateOrCreate(
            ['slug' => Role::ROLE_COMPANY_OWNER, 'guard_name' => 'api'],
            ['name' => ['ar' => 'مالك شركة', 'en' => 'Company Owner']]
        );
        $ownerRole->syncPermissions($allPermissionNames);

        $managerRole = Role::updateOrCreate(
            ['slug' => Role::ROLE_COMPANY_MANAGER, 'guard_name' => 'api'],
            ['name' => ['ar' => 'مدير شركة', 'en' => 'Company Manager']]
        );
        $managerRole->syncPermissions($allPermissionNames);

        $employeeRole = Role::updateOrCreate(
            ['slug' => Role::ROLE_COMPANY_EMPLOYEE, 'guard_name' => 'api'],
            ['name' => ['ar' => 'موظف شركة', 'en' => 'Company Employee']]
        );
        $employeeRole->syncPermissions([
            'company-properties-index',
            'company-properties-show',
            'company-properties-create',
            'company-properties-edit',
        ]);
    }
}
