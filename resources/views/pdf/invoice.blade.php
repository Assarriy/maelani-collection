<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice - {{ $order->order_number }}</title>
    <style>
        @page {
            margin: 28px 30px;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #34362d;
            font-size: 10px;
            line-height: 1.45;
            margin: 0;
        }
        .header {
            border-bottom: 2px solid #111827;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header table,
        .info-table,
        .items-table,
        .total-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .logo-cell { width: 82px; vertical-align: middle; }
        .logo { width: 76px; height: 76px; }
        .brand-cell { vertical-align: middle; }
        .brand-title {
            font-size: 19px;
            font-weight: bold;
            color: #746816;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .tagline {
            font-size: 9px;
            color: #77766d;
            margin-top: 2px;
        }
        .contact-line {
            font-size: 8px;
            color: #77766d;
            margin-top: 7px;
        }
        .invoice-cell {
            width: 205px;
            text-align: right;
            vertical-align: middle;
        }
        .invoice-label {
            color: #746816;
            font-size: 19px;
            font-weight: bold;
            letter-spacing: 1.4px;
        }
        .order-number {
            color: #34362d;
            font-size: 11px;
            font-weight: bold;
            margin-top: 4px;
        }
        .invoice-date {
            color: #77766d;
            font-size: 9px;
            margin-top: 3px;
        }
        .badge {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 12px;
            font-size: 8px;
            font-weight: bold;
            margin-top: 6px;
        }
        .badge-success { background: #e4efe6; color: #315b3c; }
        .badge-warning { background: #f7f0d9; color: #75651c; }
        .badge-primary { background: #e7edf4; color: #405a79; }
        .info-table {
            margin-bottom: 18px;
        }
        .info-table td {
            width: 50%;
            vertical-align: top;
        }
        .card {
            background-color: #fbfaf5;
            border: 1px solid #e8e3ce;
            padding: 11px 12px;
            line-height: 1.6;
        }
        .card-title {
            color: #746816;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: 5px;
        }
        table.items-table {
            margin-bottom: 17px;
        }
        table.items-table th {
            background-color: #746816;
            color: #ffffff;
            font-weight: bold;
            padding: 9px 8px;
            text-align: left;
            font-size: 9px;
        }
        table.items-table td {
            border-bottom: 1px solid #ecebe5;
            padding: 8px;
            font-size: 9px;
            vertical-align: top;
        }
        table.items-table tbody tr:nth-child(even) {
            background-color: #fbfaf6;
        }
        .section-title {
            color: #746816;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: .6px;
            margin: 0 0 7px;
        }
        .total-box {
            width: 285px;
            float: right;
            margin: 0 0 17px 16px;
            border: 1px solid #e8e3ce;
            background-color: #fbfaf5;
            padding: 8px;
        }
        .total-box td {
            padding: 5px 7px;
            font-size: 9px;
            border-bottom: 1px solid #eeece3;
        }
        .total-box tr:last-child td {
            border-bottom: 0;
        }
        .grand-total {
            background-color: #f1eedc;
            color: #645a19;
            font-size: 11px;
            font-weight: bold;
        }
        .dp-row td {
            color: #746816;
            font-weight: bold;
        }
        .bank-info {
            clear: both;
            background: #fbfaf5;
            border: 1px solid #e8e3ce;
            border-left: 3px solid #111827;
            padding: 10px 12px;
            font-size: 9px;
            margin-top: 12px;
            page-break-inside: avoid;
        }
        .bank-title {
            color: #746816;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .muted { color: #77766d; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .shipment-table {
            page-break-inside: avoid;
            margin-bottom: 15px;
        }
        .footer {
            clear: both;
            border-top: 1px solid #e8e3ce;
            color: #89877d;
            font-size: 8px;
            margin-top: 20px;
            padding-top: 8px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td class="logo-cell">
                    <img class="logo" src="{{ $logoDataUri }}" alt="Logo Maelani Collection">
                </td>
                <td class="brand-cell">
                    <div class="brand-title">{{ $storeName }}</div>
                    <div class="tagline">{{ $storeTagline }}</div>
                    <div class="contact-line">{{ $address }} &nbsp;|&nbsp; WhatsApp: {{ $whatsapp }}</div>
                </td>
                <td class="invoice-cell">
                    <div class="invoice-label">INVOICE</div>
                    <div class="order-number">{{ $order->order_number }}</div>
                    <div class="invoice-date">{{ $order->created_at->format('d F Y, H:i') }} WIB</div>
                    <div>
                        <span class="badge {{ $order->status === 'paid' ? 'badge-success' : 'badge-warning' }}">
                            {{ $order->getStatusLabel() }}
                        </span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-table">
        <tr>
            <td style="width: 50%;">
                <div class="card" style="margin-right: 6px;">
                    <div class="card-title">Informasi Penerima</div>
                    <strong>{{ $order->customer_name }}</strong><br>
                    WhatsApp: {{ $order->customer_phone }}<br>
                    <span class="muted">{{ $order->customer_address ?? '-' }}</span>
                </div>
            </td>
            <td style="width: 50%;">
                <div class="card">
                    <div class="card-title">Detail Pesanan</div>
                    Tipe Akun: <strong>{{ ucfirst(str_replace('_', ' ', $order->user_role)) }}</strong>
                    @if($order->discount_percentage > 0)
                        (Diskon {{ $order->discount_percentage }}%)
                    @endif
                    <br>
                    Sistem Pesanan: <strong>{{ $order->type === 'pre_order' ? 'Pre-Order' : 'Ready Stock' }}</strong><br>
                    Catatan: {{ $order->notes ?? '-' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rincian Produk</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th>Nama Produk & Spesifikasi</th>
                <th>Variasi</th>
                <th class="text-right" style="width: 90px;">Harga Satuan</th>
                <th class="text-center" style="width: 40px;">Qty</th>
                <th class="text-right" style="width: 100px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $i => $item)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if($item->notes)
                            <div style="font-size: 9px; color: #777;">Catatan: {{ $item->notes }}</div>
                        @endif
                    </td>
                    <td>{{ $item->variant_info ?? '-' }}</td>
                    <td class="text-right">Rp {{ number_format((float) ($item->original_unit_price ?? $item->unit_price), 0, ',', '.') }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">Rp {{ number_format((float) ($item->original_unit_price ?? $item->unit_price) * $item->quantity, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($order->shipments->count() > 1)
        <div class="shipment-table">
            <div class="section-title">Pembagian Pengiriman ({{ $order->shipments->count() }} alamat)</div>
            <table class="items-table" style="margin-top: 6px;">
                <thead>
                    <tr>
                        <th style="width: 130px;">Tujuan</th>
                        <th>Alamat</th>
                        <th>Produk</th>
                        <th style="width: 110px;">No. Resi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->shipments as $shipmentIndex => $shipment)
                        <tr>
                            <td>
                                Tujuan {{ $shipmentIndex + 1 }}<br>
                                <span style="color: #777;">{{ $shipment->recipient_name }} ({{ $shipment->total_quantity }} pcs)</span>
                            </td>
                            <td>{{ $shipment->full_address }}</td>
                            <td>
                                @foreach($shipment->items as $shipmentItem)
                                    {{ $shipmentItem->orderItem?->product_name ?? 'Produk' }} x{{ $shipmentItem->quantity }}@if(! $loop->last), @endif
                                @endforeach
                            </td>
                            <td>{{ $shipment->tracking_number ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="total-box">
        <table>
            <tr>
                <td>Subtotal:</td>
                <td class="text-right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if($order->discount_amount > 0)
                <tr>
                    <td style="color: #315b3c;">Diskon {{ (int) $order->items->sum('quantity') }} pcs ({{ rtrim(rtrim(number_format((float) $order->discount_percentage, 2, ',', '.'), '0'), ',') }}%):</td>
                    <td class="text-right" style="color: #315b3c;">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr class="grand-total">
                <td><strong>TOTAL BAYAR:</strong></td>
                <td class="text-right"><strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong></td>
            </tr>
            @if($order->type === 'pre_order')
                <tr class="dp-row">
                    <td>Minimal DP ({{ rtrim(rtrim(number_format($minimumDpPercentage, 2, ',', '.'), '0'), ',') }}%):</td>
                    <td class="text-right">Rp {{ number_format($minimumDpAmount, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr>
                <td>Status Tagihan:</td>
                <td class="text-right">{{ $order->getBillingStatusLabel() }}</td>
            </tr>
            <tr>
                <td>Status Barang:</td>
                <td class="text-right">{{ $order->getGoodsStatusLabel() }}</td>
            </tr>
            <tr>
                <td>DP Dibayar:</td>
                <td class="text-right">Rp {{ number_format($order->dp_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Pelunasan:</td>
                <td class="text-right">Rp {{ number_format($order->settlement_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Sisa Tagihan:</td>
                <td class="text-right">Rp {{ number_format($order->getOutstandingAmount(), 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    @if($order->billing_notes)
        <div class="bank-info">
            <div class="bank-title">Catatan Tagihan</div>
            {!! nl2br(e($order->billing_notes)) !!}
        </div>
    @endif

    <div class="bank-info">
        <div class="bank-title">Informasi Pembayaran / Rekening Resmi</div>
        {!! nl2br(e($bankInfo)) !!}
        <div style="margin-top: 5px; color: #666;">
            *Setelah transfer, harap konfirmasi bukti transfer melalui WhatsApp Admin di {{ $whatsapp }} dengan mencantumkan Nomor Pesanan <strong>{{ $order->order_number }}</strong>.
        </div>
    </div>
    <div class="footer">Terima kasih telah berbelanja di {{ $storeName }}.</div>
</body>
</html>
