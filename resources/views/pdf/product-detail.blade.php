<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Product Detail</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 14px;
            color: #111827;
        }

        .title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 24px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            border: 1px solid #d1d5db;
            padding: 10px;
        }

        td:first-child {
            width: 180px;
            font-weight: bold;
            background: #f3f4f6;
        }
    </style>
</head>
<body>
    <div class="title">Product Detail</div>

    <table>
        <tr>
            <td>Name</td>
            <td>{{ $product->name }}</td>
        </tr>
        <tr>
            <td>Code</td>
            <td>{{ $product->code }}</td>
        </tr>
        <tr>
            <td>Price</td>
            <td>{{ number_format($product->price) }} {{ $product->currency }}</td>
        </tr>
        <tr>
            <td>Color</td>
            <td>{{ $product->color }}</td>
        </tr>
        <tr>
            <td>Description</td>
            <td>{{ $product->description }}</td>
        </tr>
    </table>
</body>
</html>