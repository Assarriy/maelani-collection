<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Pesanan - {{ $recapUser->name }} - {{ $monthLabel }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333333;
            font-size: 11px;
            margin: 20px;
        }
        .header {
            border-bottom: 2px solid #111827;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .brand-title {
            font-size: 22px;
            font-weight: bold;
            color: #776B17;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            color: #444444;
            margin-top: 4px;
        }
        .meta-box {
            background-color: #F7F8FA;
            border: 1px solid #E5DFB3;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .meta-box table {
            width: 100%;
        }
        .meta-box td {
            padding: 3px 0;
            font-size: 11px;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #776B17;
            border-bottom: 1px solid #D1C98B;
            padding-bottom: 4px;
            margin-top: 15px;
            margin-bottom: 8px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.data-table th {
            background-color: #111827;
            color: #ffffff;
            font-weight: bold;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
        }
        table.data-table td {
            border-bottom: 1px solid #EBEBEB;
            padding: 6px 8px;
            font-size: 10px;
        }
        table.data-table tr:nth-child(even) {
            background-color: #FCFBF7;
        }
        .total-row {
            background-color: #F1EED1 !important;
            font-weight: bold;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
        }
        .badge-success { background: #D1E7DD; color: #0F5132; }
        .badge-warning { background: #FFF3CD; color: #664D03; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <div class="brand-title">{{ $storeName }}</div>
                    <div class="doc-title">Laporan Rekapitulasi Pesanan Bulanan — {{ $recapUser->name }}</div>
                </td>
                <td style="text-align: right;">
                    <div style="font-size: 10px; color: #777;">
                        Periode: {{ $monthLabel }}<br>
                        Dicetak pada: {{ now()->format('d F Y, H:i') }} WIB<br>
                        WhatsApp Admin: {{ $whatsapp }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="meta-box">
        <table>
            <tr>
                <td style="width: 18%; font-weight: bold;">Nama Akun:</td>
                <td style="width: 32%;"><strong>{{ $recapUser->name }}</strong></td>
                <td style="width: 18%; font-weight: bold;">Tipe Akun:</td>
                <td style="width: 32%;">{{ ucfirst(str_replace('_', ' ', $recapUser->role)) }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Email:</td>
                <td>{{ $recapUser->email }}</td>
                <td style="font-weight: bold;">WhatsApp:</td>
                <td>{{ $recapUser->phone ?: '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Periode:</td>
                <td>{{ $monthLabel }}</td>
                <td style="font-weight: bold;">Jumlah Pesanan:</td>
                <td>{{ $recap['order_count'] ?? 0 }} pesanan</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Total Pcs Dipesan:</td>
                <td>{{ $recap['total_pcs'] ?? 0 }} pcs</td>
                <td style="font-weight: bold;">Total Pengeluaran:</td>
                <td style="color: #15803d; font-weight: bold;">Rp {{ number_format($recap['total_nominal'] ?? 0, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    <!-- Produk yang Dipesan -->
    <div class="section-title">1. PRODUK YANG DIPESAN</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th>Nama Produk</th>
                <th class="text-center" style="width: 120px;">Total Pcs</th>
            </tr>
        </thead>
        <tbody>
            @php $idx = 1; $sumPcs = 0; @endphp
            @forelse(($recap['products'] ?? collect()) as $productName => $pcs)
                @php $sumPcs += $pcs; @endphp
                <tr>
                    <td class="text-center">{{ $idx++ }}</td>
                    <td><strong>{{ $productName }}</strong></td>
                    <td class="text-center"><strong>{{ $pcs }} pcs</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center">Belum ada pesanan tercatat pada periode {{ $monthLabel }}.</td>
                </tr>
            @endforelse
            @if(($recap['products'] ?? collect())->isNotEmpty())
                <tr class="total-row">
                    <td colspan="2" class="text-right">TOTAL KESELURUHAN:</td>
                    <td class="text-center">{{ $sumPcs }} pcs</td>
                </tr>
            @endif
        </tbody>
    </table>

    <!-- Rincian Pesanan -->
    <div class="section-title">2. RINCIAN PESANAN</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px;" class="text-center">No</th>
                <th style="width: 95px;">No. Pesanan</th>
                <th style="width: 80px;">Tanggal</th>
                <th style="width: 95px;">Status</th>
                <th>Produk (Qty)</th>
                <th class="text-right" style="width: 95px;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @php $idx = 1; $sumOrders = 0; $sumNominal = 0; @endphp
            @forelse($orders as $order)
                @php
                    $idx2 = $idx++;
                    $sumOrders++;
                    $sumNominal += (float) $order->total;
                    $isDone = in_array($order->status, [\App\Models\Order::STATUS_PAID, \App\Models\Order::STATUS_COMPLETED], true);
                    $orderProducts = $order->items
                        ->map(fn ($item) => $item->product_name.' ('.$item->quantity.')')
                        ->implode(', ');
                @endphp
                <tr>
                    <td class="text-center">{{ $idx2 }}</td>
                    <td><strong>{{ $order->order_number }}</strong></td>
                    <td>{{ $order->created_at->format('d/m/Y') }}</td>
                    <td>
                        <span class="badge {{ $isDone ? 'badge-success' : 'badge-warning' }}">
                            {{ $order->getStatusLabel() }}
                        </span>
                    </td>
                    <td>{{ $orderProducts }}</td>
                    <td class="text-right">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada pesanan tercatat pada periode {{ $monthLabel }}.</td>
                </tr>
            @endforelse
            @if($orders->isNotEmpty())
                <tr class="total-row">
                    <td colspan="4" class="text-right">TOTAL KESELURUHAN ({{ $sumOrders }} pesanan):</td>
                    <td></td>
                    <td class="text-right">Rp {{ number_format($sumNominal, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
