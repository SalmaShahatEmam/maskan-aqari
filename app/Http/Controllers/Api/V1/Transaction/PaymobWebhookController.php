<?php

namespace App\Http\Controllers\Api\V1\Transaction;

use App\Actions\Order\HandlePaymobCallbackAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Dashboard\OrderResource;
use App\Http\Resources\Api\V1\Dashboard\PaymentResource;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymobWebhookController extends Controller
{
    use ApiResponseTrait;

    /**
     * Receive and verify Paymob server-to-server webhook callbacks.
     */
    public function handle(Request $request, HandlePaymobCallbackAction $action): JsonResponse
    {
        $hmac = $request->query('hmac') ?? $request->input('hmac');
        $result = $action->handle($request->all(), is_string($hmac) ? $hmac : null);

        $data = [
            'already_processed' => $result['already_processed'],
            'order' => OrderResource::make($result['order']),
        ];

        if (isset($result['payment'])) {
            $data['payment'] = PaymentResource::make($result['payment']);
        }

        return $this->respondWithSuccess(__('Paymob webhook processed successfully'), $data);
    }
}
