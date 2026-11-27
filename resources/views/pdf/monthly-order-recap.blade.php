<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Pesanan Bulanan - {{ $monthLabel }}</title>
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
                    <div class="doc-title">Laporan Rekapitulasi Pesanan Bulanan per Akun</div>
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
                <td style="width: 20%; font-weight: bold;">Periode:</td>
                <td style="width: 24%;">{{ $monthLabel }}</td>
                <td style="width: 18%; font-weight: bold;">Akun Aktif:</td>
                <td style="width: 18%;">{{ $totalAccounts }} akun</td>
                <td style="width: 20%; font-weight: bold;">Jumlah Pesanan:</td>
                <td>{{ $totalOrders }} pesanan</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Total Pcs Dipesan:</td>
                <td>{{ $totalPcs }} pcs</td>
                <td style="font-weight: bold;">Total Pengeluaran:</td>
                <td style="color: #15803d; font-weight: bold;">Rp {{ number_format($totalSpent, 0, ',', '.') }}</td>
                <td></td>
                <td></td>
            </tr>
        </table>
    </div>

    <div class="section-title">RINCIAN PESANAN PER AKUN PELANGGAN</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px;" class="text-center">No</th>
                <th style="width: 110px;">Nama Akun</th>
                <th style="width: 55px;">Tipe Akun</th>
                <th style="width: 150px;">Kontak</th>
                <th class="text-center" style="width: 70px;">Jumlah Pesanan</th>
                <th class="text-center" style="width: 60px;">Total Pcs</th>
                <th>Produk yang Dipesan</th>
                <th class="text-right" style="width: 95px;">Total Pengeluaran</th>
            </tr>
        </thead>
        <tbody>
            @php
                $no = 1;
                $sumOrders = 0;
                $sumPcs = 0;
                $sumSpent = 0;
            @endphp
            @forelse($recaps as $recap)
                @php
                    $sumOrders += $recap['order_count'];
                    $sumPcs += $recap['total_pcs'];
                    $sumSpent += $recap['total_nominal'];
                    $productList = $recap['products']
                        ->map(fn (int $pcs, string $name) => $name.' ('.$pcs.' pcs)')
                        ->implode(', ');
                @endphp
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td><strong>{{ $recap['user']->name }}</strong></td>
                    <td>{{ ucfirst(str_replace('_', ' ', $recap['user']->role)) }}</td>
                    <td>{{ $recap['user']->email }}{{ $recap['user']->phone ? ' / '.$recap['user']->phone : '' }}</td>
                    <td class="text-center">{{ $recap['order_count'] }} pesanan</td>
                    <td class="text-center"><strong>{{ $recap['total_pcs'] }} pcs</strong></td>
                    <td>{{ $productList }}</td>
                    <td class="text-right">Rp {{ number_format($recap['total_nominal'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Belum ada pesanan tercatat pada periode {{ $monthLabel }}.</td>
                </tr>
            @endforelse
            @if($recaps->isNotEmpty())
                <tr class="total-row">
                    <td colspan="4" class="text-right">TOTAL KESELURUHAN:</td>
                    <td class="text-center">{{ $totalOrders }} pesanan</td>
                    <td class="text-center">{{ $totalPcs }} pcs</td>
                    <td></td>
                    <td class="text-right">Rp {{ number_format($totalSpent, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
