<h2>Order Confirmation</h2>

<p>Hello {{ $order->user->name }},</p>
<p>Your order #{{ $order->id }} has been placed successfully.</p>

<p><strong>Total:</strong> {{ number_format((float) $order->total_price, 2) }}</p>

<h3>Items</h3>
<ul>
    @foreach ($order->items as $item)
        <li>
            {{ $item->product?->name ?? 'Product #' . $item->product_id }} -
            Qty: {{ $item->quantity }},
            Unit: {{ number_format((float) $item->unit_price, 2) }},
            Subtotal: {{ number_format((float) $item->subtotal, 2) }}
        </li>
    @endforeach
</ul>

<p>Thank you for your purchase.</p>
