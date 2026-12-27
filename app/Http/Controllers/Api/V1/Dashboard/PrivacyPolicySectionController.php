<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Dashboard\PrivacyPolicySectionRequest;
use App\Http\Resources\Api\V1\Dashboard\PrivacyPolicySectionResource;
use App\Models\PrivacyPolicySection;
use App\Repositories\Contracts\PrivacyPolicySectionContract;
use Illuminate\Http\JsonResponse;

class PrivacyPolicySectionController extends BaseApiController
{
    public function __construct(PrivacyPolicySectionContract $repository)
    {
        parent::__construct($repository, PrivacyPolicySectionResource::class, 'privacy_policy_sections');
    }

    /**
     * List Active Privacy Policy Sections.
     *
     * Return all active privacy policy sections ordered by sort_order.
     */
    public function active(): JsonResponse
    {
        $sections = $this->repository->search(
            filters: ['is_active' => true],
            page: false,
            limit: 0,
            orderBy: 'sort_order',
            orderDir: 'asc'
        );

        return $this->respondWithSuccess(__('Active privacy policy sections'), [
            'sections' => PrivacyPolicySectionResource::collection($sections),
        ]);
    }

    /**
     * Create Privacy Policy Section.
     *
     * Add a new privacy policy section with Arabic and English title and content.
     */
    public function store(PrivacyPolicySectionRequest $request): JsonResponse
    {
        $section = $this->repository->create($request->validated());

        return $this->respondWithSuccess(__('Privacy policy section added successfully'), [
            'section' => PrivacyPolicySectionResource::make($section->refresh()),
        ]);
    }

    /**
     * Show Privacy Policy Section.
     *
     * Return details for a single privacy policy section including translations.
     */
    public function show(PrivacyPolicySection $privacyPolicy): JsonResponse
    {
        return $this->respondWithSuccess(__('Privacy policy section details'), [
            'section' => PrivacyPolicySectionResource::make($privacyPolicy),
        ]);
    }

    /**
     * Update Privacy Policy Section.
     *
     * Update an existing privacy policy section's title, content, icon, sort order, or active status.
     */
    public function update(PrivacyPolicySectionRequest $request, PrivacyPolicySection $privacyPolicy): JsonResponse
    {
        $section = $this->repository->update($privacyPolicy, $request->validated());

        return $this->respondWithSuccess(__('Privacy policy section updated successfully'), [
            'section' => PrivacyPolicySectionResource::make($section),
        ]);
    }

    /**
     * Delete Privacy Policy Section.
     *
     * Remove a privacy policy section from the system.
     */
    public function destroy(PrivacyPolicySection $privacyPolicy): JsonResponse
    {
        $deleted = $this->repository->remove($privacyPolicy);

        if (! $deleted) {
            return $this->errorWrongArgs(trans('messages.responses.can_not_delete'));
        }

        return $this->respondWithSuccess(trans('messages.responses.deleted'));
    }

    /**
     * Toggle Privacy Policy Section Active Status.
     *
     * Enable or disable a privacy policy section's active status.
     */
    public function toggleActive(PrivacyPolicySection $privacyPolicy): JsonResponse
    {
        $section = $this->repository->toggleActive($privacyPolicy);

        return $this->respondWithSuccess(__('Privacy policy section status updated successfully'), [
            'section' => PrivacyPolicySectionResource::make($section),
        ]);
    }
}
