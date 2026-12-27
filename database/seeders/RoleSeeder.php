<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's base roles without assigning permissions yet.
     */
    public function run(): void
    {
        $roles = [
            [
                'slug' => Role::DEFAULT_ROLE_SUPER_ADMIN,
                'name' => ['ar' => 'أدمن', 'en' => 'Admin'],
            ],
            [
                'slug' => Role::ROLE_INDIVIDUAL,
                'name' => ['ar' => 'مستخدم فردي', 'en' => 'Individual'],
            ],
            [
                'slug' => Role::ROLE_OWNER,
                'name' => ['ar' => 'مالك عقار', 'en' => 'Owner'],
            ],
            [
                'slug' => Role::ROLE_BROKER,
                'name' => ['ar' => 'بروكر', 'en' => 'Broker'],
            ],
            [
                'slug' => Role::ROLE_COMPANY_OWNER,
                'name' => ['ar' => 'مالك شركة', 'en' => 'Company Owner'],
            ],
            [
                'slug' => Role::ROLE_COMPANY_MANAGER,
                'name' => ['ar' => 'مدير شركة', 'en' => 'Company Manager'],
            ],
            [
                'slug' => Role::ROLE_COMPANY_EMPLOYEE,
                'name' => ['ar' => 'موظف شركة', 'en' => 'Company Employee'],
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                [
                    'slug' => $role['slug'],
                    'guard_name' => 'api',
                ],
                [
                    'name' => $role['name'],
                ]
            );
        }
    }
}
