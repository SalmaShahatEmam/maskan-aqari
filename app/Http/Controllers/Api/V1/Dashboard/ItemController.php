<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Enum\UserTypeEnum;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Dashboard\ItemRequest;
use App\Http\Resources\Api\V1\Dashboard\ItemResource;
use App\Models\Item;
use App\Repositories\Contracts\ItemContract;
use Illuminate\Http\JsonResponse;

class ItemController extends BaseApiController
{
    public function __construct(ItemContract $repository)
    {
        parent::__construct($repository, ItemResource::class, 'items');

        if (
            auth('api')->check()
            && auth('api')->user()->type === UserTypeEnum::ADMIN
            && ! request()->filled('ignorePermissionCheck')
        ) {
            $this->middleware(['permission:items-create'])->only('store');
            $this->middleware(['permission:items-show'])->only('show');
            $this->middleware(['permission:items-activate'])->only('toggleActive');
        }
    }

    /**
     * List Active Items.
     *
     * Return all active items without pagination.
     */
    public function active(): JsonResponse
    {
        $items = $this->repository->search(
            filters: ['is_active' => true],
            page: false,
            limit: 0
        );

        return $this->respondWithSuccess(__('Active items'), [
            'items' => ItemResource::collection($items),
        ]);
    }

    /**
     * Create Item.
     *
     * Store a new item in the catalog.
     */
    public function store(ItemRequest $request): JsonResponse
    {
        $item = $this->repository->create($request->validated());

        return $this->respondWithSuccess(__('Item added successfully'), [
            'item' => ItemResource::make($item->refresh()),
        ]);
    }

    /**
     * Show Item Details.
     *
     * Return details for a single item.
     */
    public function show(Item $item): JsonResponse
    {
        return $this->respondWithSuccess(__('Item details'), [
            'item' => ItemResource::make($item),
        ]);
    }

    /**
     * Update Item.
     *
     * Update an existing item's details.
     */
    public function update(ItemRequest $request, Item $item): JsonResponse
    {
        $item = $this->repository->update($item, $request->validated());

        return $this->respondWithSuccess(__('Item updated successfully'), [
            'item' => ItemResource::make($item),
        ]);
    }

    /**
     * Delete Item.
     *
     * Delete an item if it can be removed.
     */
    public function destroy(Item $item): JsonResponse
    {
        $deleted = $this->repository->remove($item);

        if (! $deleted) {
            return $this->errorWrongArgs(trans('messages.responses.can_not_delete'));
        }

        return $this->respondWithSuccess(trans('messages.responses.deleted'));
    }

    /**
     * Toggle Item Active Status.
     *
     * Enable or disable an item's active status.
     */
    public function toggleActive(Item $item): JsonResponse
    {
        $item = $this->repository->toggleActive($item);

        return $this->respondWithSuccess(__('Item status updated successfully'), [
            'item' => ItemResource::make($item),
        ]);
    }
}
