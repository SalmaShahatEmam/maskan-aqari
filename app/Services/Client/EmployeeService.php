<?php

namespace App\Services\Client;

use App\Enum\UserStatusEnum;
use App\Enum\UserTypeEnum;
use App\Mail\EmployeeInvitationMail;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\EmployeeContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class EmployeeService
{
    public function __construct(
        private readonly EmployeeContract $repository,
        private readonly EmployeeWhatsAppInvitationService $whatsAppInvitationService
    ) {
    }

    public function list(User $actor, array $filters, array $relations, int $limit = 10): array
    {
        $this->ensureCanManage($actor);

        $companyId = (int) $actor->company_id;
        $scopedFilters = array_merge($filters, ['company_id' => $companyId]);

        $employees = $this->repository
            ->freshQuery()
            ->withCount(['properties'])
            ->search(
                filters: $scopedFilters,
                relations: $relations,
                applyOrder: true,
                page: true,
                limit: $limit,
                orderBy: 'id'
            );

        $stats = [
            'total' => $this->repository->countWithFilters(['company_id' => $companyId]),
            'active' => $this->repository->countWithFilters(['company_id' => $companyId, 'status' => UserStatusEnum::ACTIVE]),
            'pending' => $this->repository->countWithFilters(['company_id' => $companyId, 'status' => UserStatusEnum::PENDING]),
            'inactive' => $this->repository->countWithFilters(['company_id' => $companyId, 'status' => UserStatusEnum::SUSPENDED]),
        ];

        return [
            'stats' => $stats,
            'employees' => $employees,
        ];
    }

    public function show(User $actor, Employee $employee, array $relations): Employee
    {
        $this->ensureCanManage($actor, $employee);

        return $employee->load($relations)->loadCount('properties');
    }

    public function create(User $actor, array $validated, array $relations): Employee
    {
        $this->ensureCanManage($actor);
        $actor->loadMissing('company');

        $plainPassword = $this->generateStrongPassword();
        $roleSlug = $validated['role'];

        $employee = DB::transaction(function () use ($actor, $validated, $plainPassword, $roleSlug) {
            $employeeUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
                'password' => $plainPassword,
                'type' => UserTypeEnum::COMPANY_EMPLOYEE,
                'company_id' => $actor->company_id,
                'status' => UserStatusEnum::PENDING,
                'is_active' => 0,
            ]);

            $employeeUser->syncRoles([$this->findOrCreateCompanyRole($roleSlug)]);

            return $this->repository->create([
                'user_id' => $employeeUser->id,
                'company_id' => $actor->company_id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
                'country_code' => $validated['country_code'],
                'whatsapp' => $validated['whatsapp'],
                'whatsapp_country_code' => $validated['whatsapp_country_code'],
                'role_slug' => $roleSlug,
                'status' => UserStatusEnum::PENDING,
                'is_active' => false,
                'invitation_sent_at' => now(),
            ]);
        });

        // Temporarily disabled until SMTP is configured on the server
        // $this->sendInvitationEmail($employee, $actor->company?->name ?? config('app.name'), $plainPassword);

        $employee->load($relations)->loadCount('properties');
        $employee->setAttribute('temporary_password', $plainPassword);
        $employee->setAttribute('whatsapp_invitation', $this->whatsAppInvitationService->build($employee, $actor, $plainPassword));

        return $employee;
    }

    public function update(User $actor, Employee $employee, array $validated, array $relations): Employee
    {
        $this->ensureCanManage($actor, $employee);

        DB::transaction(function () use ($employee, $validated) {
            $employeeData = array_filter([
                'name' => $validated['name'] ?? null,
                'email' => $validated['email'] ?? null,
                'mobile' => $validated['mobile'] ?? null,
                'country_code' => $validated['country_code'] ?? null,
                'whatsapp' => $validated['whatsapp'] ?? null,
                'whatsapp_country_code' => $validated['whatsapp_country_code'] ?? null,
                'role_slug' => $validated['role'] ?? null,
            ], fn ($v) => !is_null($v));

            if (!empty($employeeData)) {
                $employee->update($employeeData);
            }

            if ($user = $employee->user) {
                $userData = array_filter([
                    'name' => $validated['name'] ?? null,
                    'email' => $validated['email'] ?? null,
                    'mobile' => $validated['mobile'] ?? null,
                ], fn ($v) => !is_null($v));

                if (!empty($userData)) {
                    $user->update($userData);
                }

                if (isset($validated['role'])) {
                    $user->syncRoles([$this->findOrCreateCompanyRole($validated['role'])]);
                }
            }
        });

        return $employee->load($relations)->loadCount('properties');
    }

    public function toggleActive(User $actor, Employee $employee, array $relations): Employee
    {
        $this->ensureCanManage($actor, $employee);

        $newActive = $employee->status !== UserStatusEnum::ACTIVE;
        $newStatus = $newActive ? UserStatusEnum::ACTIVE : UserStatusEnum::SUSPENDED;

        DB::transaction(function () use ($employee, $newActive, $newStatus) {
            $employee->update([
                'is_active' => $newActive,
                'status' => $newStatus,
            ]);

            if ($employee->user) {
                $employee->user->update([
                    'is_active' => $newActive ? 1 : 0,
                    'status' => $newStatus,
                ]);

                if (!$newActive) {
                    $employee->user->tokens()->delete();
                }
            }
        });

        return $employee->load($relations)->loadCount('properties');
    }

    public function resendInvitation(User $actor, Employee $employee, array $relations): Employee
    {
        $this->ensureCanManage($actor, $employee);
        $actor->loadMissing('company');

        $plainPassword = $this->generateStrongPassword();

        DB::transaction(function () use ($employee, $plainPassword) {
            if ($employee->user) {
                $employee->user->update(['password' => $plainPassword]);
            }

            $employee->update(['invitation_sent_at' => now()]);
        });

        // Temporarily disabled until SMTP is configured on the server
        // $this->sendInvitationEmail($employee, $actor->company?->name ?? config('app.name'), $plainPassword);

        $employee->load($relations)->loadCount('properties');
        $employee->setAttribute('temporary_password', $plainPassword);
        $employee->setAttribute('whatsapp_invitation', $this->whatsAppInvitationService->build($employee, $actor, $plainPassword));

        return $employee;
    }

    public function delete(User $actor, Employee $employee): void
    {
        $this->ensureCanManage($actor, $employee);

        DB::transaction(function () use ($employee) {
            if ($employee->user) {
                $employee->user->tokens()->delete();
                $employee->user->delete();
            }

            $employee->delete();
        });
    }

    private function ensureCanManage(?User $actor, ?Employee $employee = null): void
    {
        $canManage = $actor !== null
            && !is_null($actor->company_id)
            && (
                $actor->type === UserTypeEnum::COMPANY_OWNER
                || (
                    $actor->type === UserTypeEnum::COMPANY_EMPLOYEE
                    && $actor->roles()->where('slug', Role::ROLE_COMPANY_MANAGER)->exists()
                )
            );

        if (!$canManage || ($employee && (int) $employee->company_id !== (int) $actor->company_id)) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }
    }

    private function findOrCreateCompanyRole(string $roleSlug): Role
    {
        $names = match ($roleSlug) {
            Role::ROLE_COMPANY_MANAGER => ['ar' => 'مدير شركة', 'en' => 'Company Manager'],
            default => ['ar' => 'موظف شركة', 'en' => 'Company Employee'],
        };

        return Role::firstOrCreate(
            [
                'slug' => $roleSlug,
                'guard_name' => 'api',
            ],
            [
                'name' => $names,
            ]
        );
    }

    private function generateStrongPassword(): string
    {
        return Str::password(length: 12, letters: true, numbers: true, symbols: true, spaces: false);
    }

    private function sendInvitationEmail(Employee $employee, string $companyName, string $plainPassword): void
    {
        $roleLabel = $employee->role_slug === Role::ROLE_COMPANY_MANAGER
            ? 'مدير شركة (صلاحيات كاملة)'
            : 'موظف شركة (صلاحيات محدودة)';

        Mail::to($employee->email)->sendNow(new EmployeeInvitationMail(
            name: $employee->name,
            companyName: $companyName,
            roleName: $roleLabel,
            email: $employee->email,
            phone: $employee->country_code . $employee->mobile,
            plainPassword: $plainPassword,
        ));
    }
}
