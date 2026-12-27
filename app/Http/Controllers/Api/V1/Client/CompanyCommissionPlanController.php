<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Client\CompanyCommissionPlanRequest;
use App\Http\Resources\Api\V1\Client\CompanyCommissionPlanResource;
use App\Models\CompanyCommissionPlan;
use App\Repositories\Contracts\CompanyCommissionPlanContract;
use App\Services\Client\CompanyCommissionPlanService;
use Illuminate\Http\JsonResponse;

class CompanyCommissionPlanController extends BaseApiController
{
    public function __construct(
        CompanyCommissionPlanContract $repository,
        private readonly CompanyCommissionPlanService $commissionPlanService
    ) {
        parent::__construct($repository, CompanyCommissionPlanResource::class, 'company_commission_plans');
    }

    /**
     * List Company Commission Plans.
     *
     * Return the paginated broker commission plans for the authenticated user's company, ordered by months.
     */
    public function index(): mixed
    {
        $plans = $this->commissionPlanService->list(
            actor: request()->user(),
            filters: request()->only(['months', 'is_active']),
            limit: (int) request('limit', 10)
        );

        return $this->respondWithCollection($plans);
    }

    /**
     * Create Company Commission Plan.
     *
     * Add a broker commission plan (number of months and commission percentage) for the company.
     * Allowed for company owners and company managers.
     */
    public function store(CompanyCommissionPlanRequest $request): JsonResponse
    {
        $plan = $this->commissionPlanService->create($request->user(), $request->validated());

        return $this->respondWithModel($plan, 201);
    }

    /**
     * Show Company Commission Plan.
     *
     * Return a single broker commission plan belonging to the authenticated user's company.
     */
    public function show(CompanyCommissionPlan $commissionPlan): JsonResponse
    {
        $plan = $this->commissionPlanService->show(request()->user(), $commissionPlan);

        return $this->respondWithModel($plan);
    }

    /**
     * Update Company Commission Plan.
     *
     * Update the months, commission percentage, or active status of a company commission plan.
     * Allowed for company owners and company managers.
     */
    public function update(CompanyCommissionPlanRequest $request, CompanyCommissionPlan $commissionPlan): JsonResponse
    {
        $plan = $this->commissionPlanService->update($request->user(), $commissionPlan, $request->validated());

        return $this->respondWithModel($plan);
    }

    /**
     * Delete Company Commission Plan.
     *
     * Delete a broker commission plan from the company.
     * Allowed for company owners and company managers.
     */
    public function destroy(CompanyCommissionPlan $commissionPlan): JsonResponse
    {
        $this->commissionPlanService->delete(request()->user(), $commissionPlan);

        return $this->respondWithSuccess(__('Deleted Successfully'));
    }
}
