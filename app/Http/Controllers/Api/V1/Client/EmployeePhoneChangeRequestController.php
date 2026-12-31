<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Client\ReviewPhoneChangeRequest;
use App\Http\Requests\Api\V1\Client\StorePhoneChangeRequest;
use App\Http\Resources\Api\V1\Client\EmployeePhoneChangeRequestResource;
use App\Models\Employee;
use App\Models\EmployeePhoneChangeRequest;
use App\Repositories\Contracts\EmployeePhoneChangeRequestContract;
use App\Services\Client\EmployeePhoneChangeRequestService;
use Illuminate\Http\JsonResponse;

class EmployeePhoneChangeRequestController extends BaseApiController
{
    public function __construct(
        EmployeePhoneChangeRequestContract $repository,
        private readonly EmployeePhoneChangeRequestService $service
    ) {
        parent::__construct($repository, EmployeePhoneChangeRequestResource::class, 'phone_change_requests');
        $this->relations = ['employee', 'requester', 'reviewer'];
    }

    public function index(): mixed
    {
        $companyId = $this->service->resolveCompanyId(request()->user());

        $this->conditions = [
            'where' => [
                'company_id' => $companyId,
            ],
        ];

        return parent::index();
    }

    public function store(StorePhoneChangeRequest $request, Employee $employee): JsonResponse
    {
        $phoneChangeRequest = $this->service->create($request->user(), $employee, $request->validated());

        return $this->respondWithModel($phoneChangeRequest, 201);
    }

    public function review(
        ReviewPhoneChangeRequest $request,
        EmployeePhoneChangeRequest $phoneChangeRequest
    ): JsonResponse {
        $validated = $request->validated();

        $reviewed = $this->service->review(
            actor: $request->user(),
            phoneChangeRequest: $phoneChangeRequest,
            action: $validated['action'],
            rejectionReason: $validated['rejection_reason'] ?? null
        );

        return $this->respondWithModel($reviewed);
    }
}
