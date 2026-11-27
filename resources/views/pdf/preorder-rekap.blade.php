<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Pre-Order - {{ $product->name }}</title>
    <style>
        @page {
            margin: 14px;
        }

        body {
            color: #263445;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 8px;
        }

        .report-header {
            border-bottom: 2px solid #C9A227;
            margin-bottom: 10px;
            padding-bottom: 7px;
        }

        .store-name {
            color: #7c6b1a;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .report-title {
            color: #263445;
            font-size: 14px;
            font-weight: bold;
            margin-top: 3px;
        }

        .product-name {
            color: #475569;
            font-size: 9px;
            margin-top: 3px;
        }

        .print-date {
            color: #64748b;
            font-size: 7px;
            text-align: right;
        }

        table {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        .recap-table {
            width: 100%;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 4px 3px;
        }

        thead {
            display: table-header-group;
        }

        th {
            color: #263445;
            font-size: 8px;
            font-weight: bold;
            text-align: center;
        }

        .buyer-heading {
            background: #263445;
            color: #ffffff;
            font-size: 7px;
            padding-left: 4px;
            padding-right: 4px;
            text-align: left;
            white-space: nowrap;
            width: 16%;
        }

        .color-heading {
            background: #e8ddaf;
            color: #263445;
            font-size: 8px;
            padding: 5px 3px;
        }

        .size-heading {
            background: #e9eef5;
            color: #334155;
            font-size: 7px;
            font-weight: bold;
        }

        .quantity {
            text-align: center;
            padding-left: 2px;
            padding-right: 2px;
        }

        .buyer-name {
            font-weight: normal;
            padding-left: 4px;
            padding-right: 4px;
            text-align: left;
            white-space: nowrap;
        }

        .buyer-row-alternate td {
            background: #f8fafc;
        }

        .buyer-row-alternate td.quantity {
            background: #f1f5f9;
        }

        .total-row td {
            background: #f5efd7;
            border-color: #C9A227;
            font-weight: bold;
            padding-bottom: 5px;
            padding-top: 5px;
        }

        .total-row td:first-child {
            color: #5b4b10;
        }

        .empty-row {
            color: #64748b;
            padding: 14px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="report-header">
        <table>
            <tr>
                <td style="border: 0; padding: 0;">
                    <div class="store-name">{{ $storeName }}</div>
                    <div class="report-title">Rekap Pesanan Pre-Order</div>
                    <div class="product-name">Nama Produk: <strong>{{ $product->name }}</strong></div>
                </td>
                <td class="print-date" style="border: 0; padding: 0;">
                    Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB
                </td>
            </tr>
        </table>
    </div>

    <table class="recap-table">
        <thead>
            <tr>
                <th rowspan="2" class="buyer-heading">NAMA AGEN/PEMBELI</th>
                @foreach ($colorGroups as $group)
                    <th colspan="{{ count($group['columns']) }}" class="color-heading">
                        {{ $group['name'] }}
                    </th>
                @endforeach
            </tr>
            <tr>
                @foreach ($colorGroups as $group)
                    @foreach ($group['columns'] as $column)
                        <th class="size-heading">
                            {{ $column['label'] }}
                        </th>
                    @endforeach
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($buyers as $buyer)
                <tr class="{{ $loop->even ? 'buyer-row-alternate' : 'buyer-row' }}">
                    <td class="buyer-name">{{ $buyer['name'] }}</td>
                    @foreach ($columns as $column)
                        <td class="quantity">
                            {{ $buyer['quantities'][$column['key']] ?? 0 }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) + 1 }}" class="empty-row">
                        Belum ada pesanan untuk produk pre-order ini.
                    </td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td>TOTAL</td>
                @foreach ($columns as $column)
                    <td class="quantity">{{ $totals[$column['key']] ?? 0 }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>
</body>
</html>
