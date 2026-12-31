<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Client\FaqFeedbackRequest;
use App\Http\Resources\Api\V1\Dashboard\FaqResource;
use App\Models\Faq;
use App\Repositories\Contracts\FaqContract;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    use ApiResponseTrait;

    public function __construct(protected FaqContract $repository)
    {
    }

    /**
     * List Active FAQs.
     *
     * Return active frequently asked questions localized by Accept-Language and ordered by sort_order.
     *
     * @unauthenticated
     */
    public function index(Request $request): JsonResponse
    {
        $filters = array_filter([
            'question' => $request->input('question'),
            'is_active' => true,
        ], fn ($value) => $value !== null && $value !== '');

        $faqs = $this->repository->search(
            filters: $filters,
            page: false,
            limit: 0,
            orderBy: 'sort_order',
            orderDir: 'asc'
        );

        return $this->respondWithSuccess(__('FAQs list'), [
            'faqs' => FaqResource::collection($faqs),
        ]);
    }

    /**
     * Submit FAQ Feedback.
     *
     * Record whether an FAQ answer was helpful and return updated totals.
     *
     * @unauthenticated
     */
    public function feedback(FaqFeedbackRequest $request, Faq $faq): JsonResponse
    {
        $validated = $request->validated();

        $feedback = $faq->feedbacks()->create([
            'user_id' => auth('api')->id(),
            'is_helpful' => (bool) $validated['is_helpful'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return $this->respondWithSuccess(__('Feedback submitted successfully'), [
            'id' => $feedback->id,
            'faq_id' => $faq->id,
            'is_helpful' => (bool) $feedback->is_helpful,
            'helpful_count' => $faq->feedbacks()->where('is_helpful', true)->count(),
            'not_helpful_count' => $faq->feedbacks()->where('is_helpful', false)->count(),
        ]);
    }
}
