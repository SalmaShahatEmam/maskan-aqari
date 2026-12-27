<?php

namespace App\Services\Client;

use App\Enum\UserTypeEnum;
use App\Models\Company;
use App\Models\CompanyCommissionPlan;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\CompanyCommissionPlanContract;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CompanyCommissionPlanService
{
    public function __construct(
        private readonly CompanyCommissionPlanContract $repository
    ) {
    }

    public function list(User $actor, array $filters, int $limit = 10): mixed
    {
        $company = $this->resolveCompanyOrFail($actor);
        $scopedFilters = array_merge($filters, ['company_id' => $company->id]);

        return $this->repository
            ->freshQuery()
            ->search(
                filters: $scopedFilters,
                relations: [],
                applyOrder: true,
                page: true,
                limit: max(1, min($limit, 100)),
                orderBy: 'months',
                orderDir: 'asc'
            );
    }

    public function show(User $actor, CompanyCommissionPlan $plan): CompanyCommissionPlan
    {
        $company = $this->resolveCompanyOrFail($actor);
        $this->ensureBelongsToCompany($company, $plan);

        return $plan;
    }

    public function create(User $actor, array $validated): CompanyCommissionPlan
    {
        $company = $this->resolveManageableCompanyOrFail($actor);

        return $this->repository->create([
            'company_id' => $company->id,
            'months' => $validated['months'],
            'commission_percentage' => $validated['commission_percentage'],
            'is_active' => $validated['is_active'] ?? true,
        ]);
    }

    public function update(User $actor, CompanyCommissionPlan $plan, array $validated): CompanyCommissionPlan
    {
        $company = $this->resolveManageableCompanyOrFail($actor);
        $this->ensureBelongsToCompany($company, $plan);

        return $this->repository->update($plan, $validated);
    }

    public function delete(User $actor, CompanyCommissionPlan $plan): void
    {
        $company = $this->resolveManageableCompanyOrFail($actor);
        $this->ensureBelongsToCompany($company, $plan);

        $this->repository->remove($plan);
    }

    private function resolveCompanyOrFail(User $actor): Company
    {
        if (! in_array($actor->type, UserTypeEnum::companyTypes(), true)) {
            throw new AccessDeniedHttpException(__('Only company accounts can access commission plans.'));
        }

        $company = $actor->company_id
            ? Company::find($actor->company_id)
            : $actor->ownedCompany()->first();

        if (! $company) {
            throw new AccessDeniedHttpException(__('You must complete a company profile first.'));
        }

        return $company;
    }

    private function resolveManageableCompanyOrFail(User $actor): Company
    {
        $company = $this->resolveCompanyOrFail($actor);

        $isOwner = $actor->type === UserTypeEnum::COMPANY_OWNER;
        $isManager = $actor->type === UserTypeEnum::COMPANY_EMPLOYEE
            && $actor->roles()->where('slug', Role::ROLE_COMPANY_MANAGER)->exists();

        if (! $isOwner && ! $isManager) {
            throw new AccessDeniedHttpException(__('You do not have permission to manage commission plans.'));
        }

        return $company;
    }

    private function ensureBelongsToCompany(Company $company, CompanyCommissionPlan $plan): void
    {
        if ((int) $plan->company_id !== (int) $company->id) {
            throw new AccessDeniedHttpException(__('Forbidden'));
        }
    }
}
