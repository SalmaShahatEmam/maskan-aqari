<?php

namespace App\Services\Client;

use App\Enum\UserTypeEnum;
use App\Models\Employee;
use App\Models\EmployeePhoneChangeRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class EmployeePhoneChangeRequestService
{
    public function create(User $actor, Employee $employee, array $validated): EmployeePhoneChangeRequest
    {
        $isSelf = (int) $employee->user_id === (int) $actor->id;
        $isManager = $this->canManageCompany($actor, $employee->company_id);

        if (! $isSelf && ! $isManager) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        if ($validated['new_mobile'] === $employee->mobile) {
            throw ValidationException::withMessages([
                'new_mobile' => [__('New mobile must be different from current mobile')],
            ]);
        }

        $hasPending = EmployeePhoneChangeRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', EmployeePhoneChangeRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'employee_id' => [__('There is already a pending phone change request for this employee')],
            ]);
        }

        $mobileTaken = Employee::query()
            ->where('mobile', $validated['new_mobile'])
            ->where('id', '!=', $employee->id)
            ->exists()
            || User::query()
                ->where('mobile', $validated['new_mobile'])
                ->where('id', '!=', $employee->user_id)
                ->exists();

        if ($mobileTaken) {
            throw ValidationException::withMessages([
                'new_mobile' => [__('Mobile number is already in use')],
            ]);
        }

        return EmployeePhoneChangeRequest::create([
            'employee_id' => $employee->id,
            'company_id' => $employee->company_id,
            'requested_by' => $actor->id,
            'old_mobile' => $employee->mobile,
            'old_country_code' => $employee->country_code,
            'new_mobile' => $validated['new_mobile'],
            'new_country_code' => $validated['new_country_code'],
            'new_whatsapp' => $validated['new_whatsapp'] ?? null,
            'new_whatsapp_country_code' => $validated['new_whatsapp_country_code'] ?? null,
            'status' => EmployeePhoneChangeRequest::STATUS_PENDING,
        ]);
    }

    public function review(
        User $actor,
        EmployeePhoneChangeRequest $phoneChangeRequest,
        string $action,
        ?string $rejectionReason = null
    ): EmployeePhoneChangeRequest {
        if (! $this->canManageCompany($actor, $phoneChangeRequest->company_id)) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        if ($phoneChangeRequest->status !== EmployeePhoneChangeRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => [__('This request has already been reviewed')],
            ]);
        }

        return DB::transaction(function () use ($actor, $phoneChangeRequest, $action, $rejectionReason) {
            if ($action === 'approve') {
                $employee = $phoneChangeRequest->employee;

                $mobileTaken = Employee::query()
                    ->where('mobile', $phoneChangeRequest->new_mobile)
                    ->where('id', '!=', $employee->id)
                    ->exists()
                    || User::query()
                        ->where('mobile', $phoneChangeRequest->new_mobile)
                        ->where('id', '!=', $employee->user_id)
                        ->exists();

                if ($mobileTaken) {
                    throw ValidationException::withMessages([
                        'new_mobile' => [__('Mobile number is already in use')],
                    ]);
                }

                $employeeUpdate = [
                    'mobile' => $phoneChangeRequest->new_mobile,
                    'country_code' => $phoneChangeRequest->new_country_code,
                ];

                if (! is_null($phoneChangeRequest->new_whatsapp)) {
                    $employeeUpdate['whatsapp'] = $phoneChangeRequest->new_whatsapp;
                }
                if (! is_null($phoneChangeRequest->new_whatsapp_country_code)) {
                    $employeeUpdate['whatsapp_country_code'] = $phoneChangeRequest->new_whatsapp_country_code;
                }

                $employee->update($employeeUpdate);

                if ($employee->user) {
                    $employee->user->update(['mobile' => $phoneChangeRequest->new_mobile]);
                }

                $phoneChangeRequest->update([
                    'status' => EmployeePhoneChangeRequest::STATUS_APPROVED,
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => null,
                ]);
            } else {
                $phoneChangeRequest->update([
                    'status' => EmployeePhoneChangeRequest::STATUS_REJECTED,
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => $rejectionReason,
                ]);
            }

            return $phoneChangeRequest;
        });
    }

    public function resolveCompanyId(User $actor): int
    {
        if (! $this->canManageCompany($actor, $actor->company_id)) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }

        return (int) $actor->company_id;
    }

    private function canManageCompany(?User $actor, mixed $companyId): bool
    {
        if (! $actor || is_null($actor->company_id) || (int) $actor->company_id !== (int) $companyId) {
            return false;
        }

        if ($actor->type === UserTypeEnum::COMPANY_OWNER) {
            return true;
        }

        return $actor->type === UserTypeEnum::COMPANY_EMPLOYEE
            && $actor->roles()->where('slug', Role::ROLE_COMPANY_MANAGER)->exists();
    }
}
