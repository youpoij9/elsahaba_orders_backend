<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidStatusTransitionException extends Exception
{
    public function __construct(string $from, string $to)
    {
        parent::__construct(__('orders.invalid_transition', ['from' => $from, 'to' => $to]));
    }

    /**
     * Render a 422 JSON response when this exception is thrown.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'data'    => null,
            'message' => $this->getMessage(),
            'errors'  => null,
        ], 422);
    }
}
