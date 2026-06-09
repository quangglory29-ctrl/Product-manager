<h2>Order {{ $order->order_number }}</h2>
<p>Status: {{ $order->status }}</p>
<p>Payment provider: {{ strtoupper($order->payment_provider) }}</p>
<p>Phone: {{ $order->phone }}</p>
<p>Shipping address: {{ $order->shipping_address }}</p>
<table width="100%" cellpadding="8" cellspacing="0" border="1">
    <thead>
        <tr>
            <th align="left">Product</th>
            <th align="right">Qty</th>
            <th align="right">Unit price</th>
            <th align="right">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product_name }}</td>
                <td align="right">{{ $item->quantity }}</td>
                <td align="right">{{ number_format($item->unit_price, 2) }} {{ $item->currency }}</td>
                <td align="right">{{ number_format($item->total, 2) }} {{ $item->currency }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<h3>Total: {{ number_format($order->total, 2) }} {{ $order->currency }}</h3>
