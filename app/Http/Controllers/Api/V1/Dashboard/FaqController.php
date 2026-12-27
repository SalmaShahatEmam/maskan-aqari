<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Dashboard\FaqRequest;
use App\Http\Resources\Api\V1\Dashboard\FaqResource;
use App\Models\Faq;
use App\Repositories\Contracts\FaqContract;
use Illuminate\Http\JsonResponse;

class FaqController extends BaseApiController
{
    public function __construct(FaqContract $repository)
    {
        parent::__construct($repository, FaqResource::class, 'faqs');
    }

    /**
     * List Active FAQs.
     *
     * Return all active frequently asked questions ordered by sort_order.
     */
    public function active(): JsonResponse
    {
        $faqs = $this->repository->search(
            filters: ['is_active' => true],
            page: false,
            limit: 0,
            orderBy: 'sort_order',
            orderDir: 'asc'
        );

        return $this->respondWithSuccess(__('Active FAQs'), [
            'faqs' => FaqResource::collection($faqs),
        ]);
    }

    /**
     * Create FAQ.
     *
     * Add a new frequently asked question with Arabic and English question/answer.
     */
    public function store(FaqRequest $request): JsonResponse
    {
        $faq = $this->repository->create($request->validated());

        return $this->respondWithSuccess(__('FAQ added successfully'), [
            'faq' => FaqResource::make($faq->refresh()),
        ]);
    }

    /**
     * Show FAQ Details.
     *
     * Return details for a single FAQ including translations.
     */
    public function show(Faq $faq): JsonResponse
    {
        return $this->respondWithSuccess(__('FAQ details'), [
            'faq' => FaqResource::make($faq),
        ]);
    }

    /**
     * Update FAQ.
     *
     * Update an existing FAQ's question, answer, icon, sort order, or active status.
     */
    public function update(FaqRequest $request, Faq $faq): JsonResponse
    {
        $faq = $this->repository->update($faq, $request->validated());

        return $this->respondWithSuccess(__('FAQ updated successfully'), [
            'faq' => FaqResource::make($faq),
        ]);
    }

    /**
     * Delete FAQ.
     *
     * Remove an FAQ from the system.
     */
    public function destroy(Faq $faq): JsonResponse
    {
        $deleted = $this->repository->remove($faq);

        if (! $deleted) {
            return $this->errorWrongArgs(trans('messages.responses.can_not_delete'));
        }

        return $this->respondWithSuccess(trans('messages.responses.deleted'));
    }

    /**
     * Toggle FAQ Active Status.
     *
     * Enable or disable an FAQ's active status.
     */
    public function toggleActive(Faq $faq): JsonResponse
    {
        $faq = $this->repository->toggleActive($faq);

        return $this->respondWithSuccess(__('FAQ status updated successfully'), [
            'faq' => FaqResource::make($faq),
        ]);
    }
}
