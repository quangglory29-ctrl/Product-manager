<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; margin: 24px; }
        h1, h2 { margin: 0 0 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #d1d5db; padding: 10px; }
        th { background: #f3f4f6; text-align: left; }
        .right { text-align: right; }
        .meta { margin-bottom: 20px; }
    </style>
</head>
<body>
    <h1>Invoice</h1>
    <div class="meta">
        <p><strong>Order:</strong> {{ $order->order_number }}</p>
        <p><strong>Status:</strong> {{ strtoupper($order->status) }}</p>
        <p><strong>Provider:</strong> {{ strtoupper($order->payment_provider) }}</p>
        <p><strong>Email:</strong> {{ $order->email }}</p>
        <p><strong>Phone:</strong> {{ $order->phone }}</p>
        <p><strong>Address:</strong> {{ $order->shipping_address }}</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Code</th>
                <th class="right">Qty</th>
                <th class="right">Unit Price</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->product_code }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ number_format($item->unit_price, 2) }} {{ $item->currency }}</td>
                    <td class="right">{{ number_format($item->total, 2) }} {{ $item->currency }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <h2 style="margin-top: 20px;">Grand Total: {{ number_format($order->total, 2) }} {{ $order->currency }}</h2>
</body>
</html>
