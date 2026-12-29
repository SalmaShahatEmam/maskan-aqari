<?php

namespace App\Services\Client;

use App\Enum\UserTypeEnum;
use App\Http\Requests\Api\V1\Client\UpdateCompanyDocumentsRequest;
use App\Http\Requests\Api\V1\Client\UpdateCompanyProfileRequest;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CompanyProfileService
{
    public function show(User $actor): Company
    {
        return $this->resolveCompanyOrFail($actor)
            ->load(['owner.roles', 'city', 'location', 'media']);
    }

    public function updateProfile(User $actor, UpdateCompanyProfileRequest $request): Company
    {
        $company = $this->resolveManageableCompanyOrFail($actor);
        $validated = $request->validated();
        $attributes = Arr::except($validated, ['logo']);

        return DB::transaction(function () use ($company, $attributes, $request): Company {
            if (! empty($attributes)) {
                $company->update($attributes);
            }

            if ($request->hasFile('logo')) {
                $company->addMediaFromRequest('logo')->toMediaCollection('logo');
            }

            return $company->fresh(['owner.roles', 'city', 'location', 'media']);
        });
    }

    public function updateDocuments(User $actor, UpdateCompanyDocumentsRequest $request): Company
    {
        $company = $this->resolveManageableCompanyOrFail($actor);
        $validated = $request->validated();

        return DB::transaction(function () use ($company, $validated, $request): Company {
            if (array_key_exists('identity_type', $validated)) {
                $company->update(['identity_type' => $validated['identity_type']]);
            }

            $fileFields = [
                'commercial_register',
                'tax_card',
                'identity_front',
                'identity_back',
                'passport',
                'identity_proof',
            ];

            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    $company->addMediaFromRequest($field)->toMediaCollection($field);
                }
            }

            return $company->fresh(['owner.roles', 'city', 'location', 'media']);
        });
    }

    private function resolveCompanyOrFail(User $actor): Company
    {
        if (! in_array($actor->type, UserTypeEnum::companyTypes(), true)) {
            throw new AccessDeniedHttpException(__('Only company accounts can access company profile.'));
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
            throw new AccessDeniedHttpException(__('You do not have permission to update company profile.'));
        }

        return $company;
    }
}
