<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Throwable;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->placeOrder(
                $request->user(),
                $request->validated()['items']
            );

            return response()->json([
                'message' => 'Order placed successfully.',
                'data' => new OrderResource($order),
            ], 201);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Order could not be processed right now. Please try again.',
            ], 500);
        }
    }

    public function index(): AnonymousResourceCollection
    {
        $orders = request()->user()
            ->orders()
            ->with('items.product')
            ->latest()
            ->paginate(10);

        return OrderResource::collection($orders);
    }

    public function show(Order $order): OrderResource|JsonResponse
    {
        if ($order->user_id !== request()->user()->id) {
            return response()->json([
                'message' => 'You are not authorized to view this order.',
            ], 403);
        }

        return new OrderResource($order->load('items.product'));
    }
}
