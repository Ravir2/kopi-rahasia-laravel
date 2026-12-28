<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __construct(
        private readonly MidtransService $midtrans
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        $result = $this->midtrans->handleNotification($payload);

        return response()->json([
            'ok' => $result['ok'],
            'message' => $result['message'],
            'idempotent' => $result['idempotent'] ?? false,
            'order_number' => $result['order_number'] ?? null,
        ], $result['status_code']);
    }
}
