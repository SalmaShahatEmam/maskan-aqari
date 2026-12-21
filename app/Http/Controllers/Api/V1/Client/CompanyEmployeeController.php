<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Enum\ProviderApprovalStatusEnum;
use App\Enum\UserStatusEnum;
use App\Enum\UserTypeEnum;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Client\CreateCompanyEmployeeRequest;
use App\Http\Resources\Api\V1\Client\CompanyEmployeeResource;
use App\Repositories\Contracts\UserContract;
use App\Services\Auth\AuthClientService;
use Illuminate\Http\JsonResponse;

class CompanyEmployeeController extends BaseApiController
{
    public function __construct(
        UserContract $repository,
        private readonly AuthClientService $authClientService
    ) {
        parent::__construct($repository, CompanyEmployeeResource::class, 'users');
        $this->relations = ['roles'];
    }

    public function index(): mixed
    {
        $owner = request()->user();

        if (!$this->isAuthorizedCompanyOwner($owner)) {
            return $this->errorUnauthorized(__('Unauthorized'));
        }

        $this->conditions = [
            'where' => [
                'company_id' => $owner->company_id,
                'type' => UserTypeEnum::COMPANY_EMPLOYEE,
            ],
        ];

        return parent::index();
    }

    public function store(CreateCompanyEmployeeRequest $request): JsonResponse
    {
        $owner = $request->user()->loadMissing('company');

        if (!$owner->company || $owner->company->approval_status !== ProviderApprovalStatusEnum::ACCEPTED) {
            return $this->respondWithErrors(__('Company not approved yet'), 416, [
                'company' => [__('Company not approved yet')],
            ]);
        }

        $employee = $this->authClientService->createCompanyEmployee($request);

        return $this->respondWithModelData(
            new CompanyEmployeeResource($employee)
        );
    }

    public function resendInvitation(int $employee): JsonResponse
    {
        $owner = request()->user();

        if (!$this->isAuthorizedCompanyOwner($owner)) {
            return $this->errorUnauthorized(__('Unauthorized'));
        }

        $invitedEmployee = $this->authClientService->resendEmployeeInvitation($owner, $employee);

        return $this->respondWithModelData(
            new CompanyEmployeeResource($invitedEmployee->load('roles'))
        );
    }

    private function isAuthorizedCompanyOwner($user): bool
    {
        return $user !== null
            && $user->type === UserTypeEnum::COMPANY_OWNER
            && !is_null($user->company_id)
            && $user->status !== UserStatusEnum::SUSPENDED;
    }
}
