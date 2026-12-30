<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Client\EmployeeRequest;
use App\Http\Resources\Api\V1\Client\EmployeeResource;
use App\Models\Employee;
use App\Repositories\Contracts\EmployeeContract;
use App\Services\Client\EmployeeService;
use Illuminate\Http\JsonResponse;

class EmployeeController extends BaseApiController
{
    public function __construct(
        EmployeeContract $repository,
        private readonly EmployeeService $employeeService
    ) {
        parent::__construct($repository, EmployeeResource::class, 'employees');
        $this->relations = ['user.roles'];
    }

    public function index(): mixed
    {
        $filters = request()->only(['keyword', 'is_active', 'status', 'role_slug']);

        if (empty($filters['keyword']) && request()->filled('search')) {
            $filters['keyword'] = request('search');
        }

        if (empty($filters['role_slug']) && request()->filled('role')) {
            $filters['role_slug'] = request('role');
        }

        $result = $this->employeeService->list(
            actor: request()->user(),
            filters: $filters,
            relations: $this->relations,
            limit: (int) request('limit', 10)
        );

        return $this->respondWithArray([
            'status' => 200,
            'message' => __('Success'),
            'data' => [
                'stats' => $result['stats'],
                'employees' => EmployeeResource::collection($result['employees'])->response()->getData(true),
            ],
        ]);
    }

    public function show(Employee $employee): JsonResponse
    {
        $employee = $this->employeeService->show(request()->user(), $employee, $this->relations);

        return $this->respondWithModel($employee);
    }

    public function store(EmployeeRequest $request): JsonResponse
    {
        $employee = $this->employeeService->create($request->user(), $request->validated(), $this->relations);

        return $this->respondWithModel($employee, 201);
    }

    public function update(EmployeeRequest $request, Employee $employee): JsonResponse
    {
        $employee = $this->employeeService->update($request->user(), $employee, $request->validated(), $this->relations);

        return $this->respondWithModel($employee);
    }

    public function toggleActive(Employee $employee): JsonResponse
    {
        $employee = $this->employeeService->toggleActive(request()->user(), $employee, $this->relations);

        return $this->respondWithModel($employee);
    }

    public function resendInvitation(Employee $employee): JsonResponse
    {
        $employee = $this->employeeService->resendInvitation(request()->user(), $employee, $this->relations);

        return $this->respondWithModel($employee);
    }

    public function destroy(Employee $employee): JsonResponse
    {
        $this->employeeService->delete(request()->user(), $employee);

        return $this->respondWithSuccess(__('Deleted Successfully'));
    }
}
