<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Dashboard\ItemResource;
use App\Models\Item;
use App\Repositories\Contracts\ItemContract;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    use ApiResponseTrait;

    public function __construct(protected ItemContract $repository)
    {
    }

    /**
     * List Active Items.
     *
     * Return a paginated list of active items with optional filtering and sorting.
     */
    public function index(Request $request): JsonResponse
    {
        $limit = max(1, min((int) $request->input('limit', 10), 100));

        $items = $this->repository->search(
            filters: $request->only(['name', 'min_price', 'max_price']),
            page: true,
            limit: $limit,
            orderBy: (string) $request->input('orderBy', 'id'),
            orderDir: (string) $request->input('orderDir', 'desc'),
            conditions: ['where' => ['is_active' => true]],
        );

        return $this->respondWithSuccess(__('Items list'), [
            'items' => ItemResource::collection($items)->response()->getData(true),
        ]);
    }

    /**
     * Show Item Details.
     *
     * Return details for a single active item. Returns 404 if the item is inactive.
     */
    public function show(Item $item): JsonResponse
    {
        if (! $item->is_active) {
            return $this->errorNotFound(__('Item not found.'));
        }

        return $this->respondWithSuccess(__('Item details'), [
            'item' => ItemResource::make($item),
        ]);
    }
}
