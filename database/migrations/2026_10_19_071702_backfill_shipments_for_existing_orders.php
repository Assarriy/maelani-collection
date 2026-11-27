<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Backfill satu pengiriman untuk setiap pesanan lama yang belum punya
     * data pengiriman, agar tampilan multi-alamat tetap konsisten.
     */
    public function up(): void
    {
        DB::table('orders')
            ->select(['id', 'customer_name', 'customer_phone', 'customer_address', 'status', 'updated_at'])
            ->orderBy('id')
            ->chunk(200, function ($orders) {
                $orderIds = $orders->pluck('id')->all();

                $existing = DB::table('shipments')
                    ->whereIn('order_id', $orderIds)
                    ->pluck('order_id')
                    ->all();

                $itemsByOrder = DB::table('order_items')
                    ->whereIn('order_id', $orderIds)
                    ->get(['id', 'order_id', 'quantity'])
                    ->groupBy('order_id');

                $now = now();

                foreach ($orders as $order) {
                    if (in_array($order->id, $existing, true)) {
                        continue;
                    }

                    $status = match ($order->status) {
                        'shipped', 'completed' => 'shipped',
                        'cancelled' => 'cancelled',
                        default => 'pending',
                    };

                    $shipmentId = DB::table('shipments')->insertGetId([
                        'order_id' => $order->id,
                        'recipient_name' => $order->customer_name,
                        'phone' => $order->customer_phone,
                        'full_address' => $order->customer_address ?? '-',
                        'tracking_number' => null,
                        'tracking_proof' => null,
                        'status' => $status,
                        'shipped_at' => $status === 'shipped' ? $order->updated_at : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $rows = $itemsByOrder->get($order->id, collect())
                        ->map(fn ($item) => [
                            'shipment_id' => $shipmentId,
                            'order_item_id' => $item->id,
                            'quantity' => $item->quantity,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ])
                        ->all();

                    if ($rows !== []) {
                        DB::table('shipment_items')->insert($rows);
                    }
                }
            });
    }

    /**
     * Tidak dihapus saat rollback: baris pengiriman yang sudah diisi admin
     * (nomor resi / gambar resi) tidak boleh hilang. Turunkan secara manual
     * bila memang ingin membuang data pengiriman.
     */
    public function down(): void
    {
        //
    }
};
