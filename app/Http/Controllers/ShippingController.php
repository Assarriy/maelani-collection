<?php

namespace App\Http\Controllers;

use App\Exceptions\RajaOngkirException;
use App\Services\RajaOngkirClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ShippingController extends Controller
{
    /**
     * Daftar provinsi untuk dropdown tujuan pengiriman (di-cache sisi server).
     */
    public function provinces(RajaOngkirClient $client): JsonResponse
    {
        return $this->locationResponse($client, fn (): array => $client->provinces());
    }

    /**
     * Daftar kota/kabupaten pada provinsi terpilih.
     */
    public function cities(RajaOngkirClient $client, int $provinceId): JsonResponse
    {
        return $this->locationResponse($client, fn (): array => $client->cities($provinceId));
    }

    /**
     * Daftar kecamatan pada kota terpilih; dipakai sebagai ID tujuan hitung ongkir.
     */
    public function districts(RajaOngkirClient $client, int $cityId): JsonResponse
    {
        return $this->locationResponse($client, fn (): array => $client->districts($cityId));
    }

    /**
     * Daftar kelurahan/desa pada kecamatan terpilih. Tarif POS/ekspedisi
     * tertentu hanya lengkap di level ini, jadi ID-nya dipakai untuk estimasi.
     */
    public function subdistricts(RajaOngkirClient $client, int $districtId): JsonResponse
    {
        return $this->locationResponse($client, fn (): array => $client->subdistricts($districtId));
    }

    /**
     * Estimasi ongkir untuk satu ekspedisi, mencakup seluruh tujuan pengiriman.
     *
     * Bobot tiap tujuan dihitung server dari quantity keranjang x berat produk,
     * sehingga angka ongkir tidak bisa dimanipulasi lewat browser.
     */
    public function estimate(Request $request, RajaOngkirClient $client): JsonResponse
    {
        if (! $client->isConfigured()) {
            return response()->json([
                'message' => 'Estimasi ongkir belum dikonfigurasi. Silakan hubungi admin untuk info ongkir.',
            ], 503);
        }

        $validated = $request->validate([
            'courier' => ['required', Rule::in(array_keys(RajaOngkirClient::COURIERS))],
            'destinations' => ['required', 'array', 'min:1', 'max:20'],
            'destinations.*.district_id' => ['required', 'integer', 'min:1'],
            'destinations.*.subdistrict_id' => ['nullable', 'integer', 'min:1'],
            'destinations.*.items' => ['nullable', 'array'],
            'destinations.*.items.*' => ['integer', 'min:1', 'max:999'],
        ]);

        $cartItems = $request->user()->cartItems()->with('product')->get();

        $shipments = [];

        foreach (array_values($validated['destinations']) as $index => $destination) {
            $shipments[$index] = [
                'district_id' => (int) $destination['district_id'],
                'subdistrict_id' => isset($destination['subdistrict_id']) ? (int) $destination['subdistrict_id'] : null,
                'weight' => $this->resolveWeight($cartItems, $destination['items'] ?? null),
            ];
        }

        try {
            $results = $client->calculateCosts($shipments, $validated['courier']);
        } catch (RajaOngkirException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Estimasi ongkir sedang tidak tersedia. Coba lagi beberapa saat lagi atau hubungi admin.',
            ], 502);
        }

        $grouped = $this->groupServicesByCourier($results);

        return response()->json([
            'courier' => $validated['courier'],
            'services' => $grouped[$validated['courier']],
            'couriers' => $grouped,
        ]);
    }

    /**
     * Respons wilayah standar; kegagalan API dikembalikan sebagai JSON anggun
     * agar UI bisa menampilkan pesan tanpa merusak halaman checkout.
     *
     * @param  callable(): array  $callback
     */
    private function locationResponse(RajaOngkirClient $client, callable $callback): JsonResponse
    {
        if (! $client->isConfigured()) {
            return response()->json([
                'available' => false,
                'data' => [],
                'message' => 'Lokasi tujuan belum dikonfigurasi.',
            ], 503);
        }

        try {
            return response()->json([
                'available' => true,
                'data' => $callback(),
            ]);
        } catch (RajaOngkirException $exception) {
            report($exception);

            return response()->json([
                'available' => true,
                'data' => [],
                'message' => $exception->getMessage(),
            ], 502);
        }
    }

    /**
     * Total bobot (gram) untuk satu tujuan; item tanpa pembagian dihitung
     * seluruh isi keranjang.
     *
     * @param  array<int|string, int|string>|null  $items
     */
    private function resolveWeight(Collection $cartItems, ?array $items): int
    {
        $weight = 0;
        $split = $items !== null && $items !== [];

        foreach ($cartItems as $cartItem) {
            $quantity = $split
                ? min((int) ($items[$cartItem->id] ?? 0), (int) $cartItem->quantity)
                : (int) $cartItem->quantity;

            $weight += $quantity * (int) ($cartItem->product?->weight_grams ?? 300);
        }

        return max(1, $weight);
    }

    /**
     * Kelompokkan layanan per ekspedisi, lalu gabungkan antar tujuan.
     *
     * Satu request API meminta semua ekspedisi sekaligus (`jnt:pos`), sehingga
     * tiap tujuan bisa berisi layanan milik lebih dari satu ekspedisi. Penggabungan
     * dilakukan per ekspedisi: layanan yang tidak tersedia di salah satu tujuan
     * gugur untuk ekspedisi tersebut saja, tanpa memengaruhi ekspedisi lain.
     *
     * @param  array<int|string, array<int, array{code: string, service: string, description: string, cost: int, etd: string}>>  $results
     * @return array<string, array<int, array{service: string, description: string, etd: string, cost: int, per_destination: array<int, int>}>>
     */
    private function groupServicesByCourier(array $results): array
    {
        $grouped = [];

        foreach (array_keys(RajaOngkirClient::COURIERS) as $code) {
            foreach (array_keys($results) as $index) {
                $grouped[$code][$index] = [];
            }
        }

        foreach ($results as $index => $services) {
            foreach ($services as $service) {
                if (isset($grouped[$service['code']][$index])) {
                    $grouped[$service['code']][$index][] = $service;
                }
            }
        }

        foreach ($grouped as $code => $destinations) {
            ksort($grouped[$code]);
            $grouped[$code] = $this->mergeServices($destinations);
        }

        return $grouped;
    }

    /**
     * Gabungkan hasil per tujuan: hanya layanan yang tersedia di semua
     * tujuan yang ditampilkan, dengan total ongkir dijumlahkan.
     *
     * @param  array<int, array<int, array{code: string, service: string, description: string, cost: int, etd: string}>>  $results
     * @return array<int, array{service: string, description: string, etd: string, cost: int, per_destination: array<int, int>}>
     */
    private function mergeServices(array $results): array
    {
        $merged = [];

        foreach (array_values($results) as $index => $services) {
            if ($index === 0) {
                foreach ($services as $service) {
                    $merged[$service['service']] = [
                        'service' => $service['service'],
                        'description' => $service['description'],
                        'etd' => $service['etd'],
                        'cost' => 0,
                        'per_destination' => [],
                    ];
                }
            }

            foreach (array_keys($merged) as $key) {
                $match = Arr::first($services, fn (array $service) => $service['service'] === $key);

                if ($match === null) {
                    unset($merged[$key]);

                    continue;
                }

                $merged[$key]['cost'] += $match['cost'];
                $merged[$key]['per_destination'][] = $match['cost'];
            }
        }

        $merged = array_values($merged);

        usort($merged, fn (array $a, array $b) => $a['cost'] <=> $b['cost']);

        return $merged;
    }
}
