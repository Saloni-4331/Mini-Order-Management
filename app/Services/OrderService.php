<?php

namespace App\Services;

use App\Jobs\SendOrderConfirmationEmailJob;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function placeOrder(User $user, array $items): Order
    {
        $order = DB::transaction(function () use ($user, $items) {
            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => 0,
                'status' => 'placed',
            ]);

            $totalPrice = 0;
            $itemsPayload = [];

            foreach ($items as $item) {
                $product = Product::query()
                    ->lockForUpdate()
                    ->findOrFail($item['product_id']);

                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock for product: {$product->name}"],
                    ]);
                }

                $subtotal = $product->price * $item['quantity'];
                $totalPrice += $subtotal;
                $product->decrement('stock', $item['quantity']);

                $itemsPayload[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                    'subtotal' => $subtotal,
                ];
            }

            $order->items()->createMany($itemsPayload);
            $order->update(['total_price' => $totalPrice]);

            return $order->load(['items.product', 'user']);
        });

        Cache::store(config('cache.default'))->increment('products:cache:version');
        SendOrderConfirmationEmailJob::dispatch($order->id);

        return $order;
    }
}
