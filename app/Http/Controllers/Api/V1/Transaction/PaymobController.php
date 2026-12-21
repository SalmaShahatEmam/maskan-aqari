<?php

namespace App\Http\Controllers\Api\V1\Transaction;

use App\Actions\Order\HandlePaymobCallbackAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Dashboard\OrderResource;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymobController extends Controller
{
    use ApiResponseTrait;

    /**
     * Handle Paymob server-to-server transaction processed webhook (POST).
     */
    public function webhook(Request $request, HandlePaymobCallbackAction $action): JsonResponse
    {
        $hmac = $request->query('hmac') ?? $request->input('hmac');
        $result = $action->handle($request->all(), is_string($hmac) ? $hmac : null);

        return $this->respondWithSuccess(__('Paymob webhook processed successfully'), [
            'already_processed' => $result['already_processed'],
            'order' => OrderResource::make($result['order']),
        ]);
    }

    /**
     * Handle Paymob browser redirect transaction response callback (GET).
     */
    public function callback(Request $request, HandlePaymobCallbackAction $action): JsonResponse
    {
        $hmac = $request->query('hmac');
        $result = $action->handle($request->query(), is_string($hmac) ? $hmac : null);

        return $this->respondWithSuccess(__('Paymob payment callback processed'), [
            'already_processed' => $result['already_processed'],
            'order' => OrderResource::make($result['order']),
        ]);
    }
}
