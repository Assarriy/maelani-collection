<?php

namespace App\Services;

use App\Exceptions\RajaOngkirException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RajaOngkirClient
{
    /**
     * Ekspedisi yang tarifnya bisa dihitung lewat API RajaOngkir. Daftar statis
     * agar pilihan ekspedisi tetap tersedia meski API ongkir sedang bermasalah.
     *
     * @var array<string, string>
     */
    public const COURIERS = [
        'jnt' => 'J&T Express',
        'pos' => 'POS Indonesia',
    ];

    /**
     * Ekspedisi yang tidak memakai tarif API ongkir. Ongkosnya dikonfirmasi
     * Admin lewat WhatsApp, jadi pembeli tetap bisa memilihnya saat checkout.
     *
     * @var array<string, string>
     */
    public const MANUAL_COURIERS = [
        'spx' => 'SPX Express',
        'indah' => 'Indah Cargo',
        'baraka' => 'Baraka',
        'lainnya' => 'Opsional/Lainnya',
    ];

    /**
     * Seluruh ekspedisi yang bisa dipilih pembeli: API + manual.
     *
     * @var array<string, string>
     */
    public const ALL_COURIERS = self::COURIERS + self::MANUAL_COURIERS;

    /**
     * Jumlah maksimal percobaan hit ongkir per tujuan saat data ekspedisi
     * pilihan belum kembali dari API (feed POS/J&T kadang bolong).
     */
    private const MAX_ATTEMPTS = 3;

    /**
     * Lama kegagalan per rute diingat (detik) supaya estimasi berulang tidak
     * membakar kuota API.
     */
    private const UNAVAILABLE_TTL_SECONDS = 60;

    /**
     * API key dan asal kirim (ID kecamatan toko) wajib terisi sebelum
     * estimasi ongkir bisa diaktifkan di checkout.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.rajaongkir.key'))
            && (filled(config('services.rajaongkir.origin_district_id'))
                || filled(config('services.rajaongkir.origin_subdistrict_id')));
    }

    /**
     * Apakah ekspedisi ini cargo manual (tarif dikonfirmasi Admin, tanpa API)?
     */
    public static function isManualCourier(?string $code): bool
    {
        return $code !== null && array_key_exists($code, self::MANUAL_COURIERS);
    }

    /**
     * Daftar provinsi (di-cache 1 hari sesuai aturan pakai API RajaOngkir).
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function provinces(): array
    {
        return Cache::remember(
            'rajaongkir.provinces',
            now()->addDay(),
            fn (): array => $this->fetchList('/destination/province'),
        );
    }

    /**
     * Daftar kota/kabupaten pada sebuah provinsi (di-cache 1 hari).
     *
     * @return array<int, array{id: int, name: string, zip_code?: string}>
     */
    public function cities(int $provinceId): array
    {
        return Cache::remember(
            'rajaongkir.cities.'.$provinceId,
            now()->addDay(),
            fn (): array => $this->fetchList('/destination/city/'.$provinceId),
        );
    }

    /**
     * Daftar kecamatan pada sebuah kota (di-cache 1 hari).
     *
     * @return array<int, array{id: int, name: string, zip_code?: string}>
     */
    public function districts(int $cityId): array
    {
        return Cache::remember(
            'rajaongkir.districts.'.$cityId,
            now()->addDay(),
            fn (): array => $this->fetchList('/destination/district/'.$cityId),
        );
    }

    /**
     * Daftar kelurahan/desa pada sebuah kecamatan (di-cache 1 hari).
     *
     * Tarif POS dan beberapa ekspedisi hanya lengkap di level kelurahan,
     * sehingga ID dari endpoint ini dipakai untuk estimasi ongkir.
     *
     * @return array<int, array{id: int, name: string, zip_code?: string}>
     */
    public function subdistricts(int $districtId): array
    {
        return Cache::remember(
            'rajaongkir.subdistricts.'.$districtId,
            now()->addDay(),
            fn (): array => $this->fetchList('/destination/sub-district/'.$districtId),
        );
    }

    /**
     * Ambil estimasi ongkir per tujuan.
     *
     * Bila ID kelurahan asal & tujuan tersedia, estimasi memakai endpoint
     * subdistrict (`/calculate/domestic-cost`) yang tarifnya lebih lengkap —
     * khususnya POS yang sering kosong di level kecamatan. Bila tidak, dipakai
     * endpoint district seperti sebelumnya.
     *
     * Percobaan pertama meminta semua ekspedisi API sekaligus (`jnt:pos`) agar
     * satu respons bisa melayani pergantian kartu ekspedisi di checkout tanpa
     * hit API tambahan. Bila ekspedisi yang dipilih tidak mengembalikan data
     * (umum pada feed POS yang bolong — API membalas "Calculate Domestic
     * Shipping Cost not found"), permintaan diulang sampai 3 kali dengan
     * hanya ekspedisi tersebut, dengan jeda singkat di antaranya.
     *
     * Endpoint biaya tidak boleh di-cache (aturan API RajaOngkir); hanya
     * kegagalan per rute yang diingat selama 60 detik.
     *
     * @param  array<int|string, array{district_id: int, subdistrict_id?: int|null, weight: int}>  $shipments
     * @return array<int|string, array<int, array{code: string, service: string, description: string, cost: int, etd: string}>>
     *
     * @throws RajaOngkirException
     */
    public function calculateCosts(array $shipments, string $courier): array
    {
        if (! $this->isConfigured()) {
            throw new RajaOngkirException('API ongkir belum dikonfigurasi.');
        }

        $originSubdistrict = (int) config('services.rajaongkir.origin_subdistrict_id');
        $useSubdistrict = $originSubdistrict > 0;

        if ($useSubdistrict) {
            foreach ($shipments as $shipment) {
                if (empty($shipment['subdistrict_id'])) {
                    $useSubdistrict = false;

                    break;
                }
            }
        }

        $origin = $useSubdistrict
            ? $originSubdistrict
            : (int) config('services.rajaongkir.origin_district_id');

        if ($origin < 1) {
            throw new RajaOngkirException('API ongkir belum dikonfigurasi.');
        }

        $results = [];
        $pending = [];

        foreach ($shipments as $index => $shipment) {
            $destination = (int) ($useSubdistrict ? $shipment['subdistrict_id'] : $shipment['district_id']);

            $results[$index] = [];
            $pending[$index] = [
                'destination_id' => $destination,
                'weight' => max(1, (int) $shipment['weight']),
                'attempts_left' => $this->wasRecentlyUnavailable($origin, $destination, $courier)
                    ? 1
                    : self::MAX_ATTEMPTS,
            ];
        }

        $costPath = $useSubdistrict
            ? '/calculate/domestic-cost'
            : '/calculate/district/domestic-cost';
        $courierParam = implode(':', array_keys(self::COURIERS));
        $round = 0;

        while ($pending !== []) {
            $round++;

            if ($round > 1) {
                $courierParam = $courier;
                usleep($round === 2 ? 300000 : 700000);
            }

            $responses = $this->poolRequests($pending, $origin, $courierParam, $costPath);

            foreach ($pending as $index => $shipment) {
                $services = $this->parseCostResponse($responses[$index]);

                if ($services !== null) {
                    $results[$index] = $this->mergeDestinationResults($results[$index], $services);
                }

                if ($this->hasCourier($results[$index], $courier)) {
                    unset($pending[$index]);

                    continue;
                }

                $pending[$index]['attempts_left']--;

                if ($pending[$index]['attempts_left'] <= 0) {
                    $this->markUnavailable($origin, (int) $shipment['destination_id'], $courier);
                    unset($pending[$index]);
                }
            }
        }

        return $results;
    }

    /**
     * Kirim satu putaran hit ongkir paralel untuk semua tujuan yang tertunda.
     *
     * @param  array<int|string, array{destination_id: int, weight: int, attempts_left: int}>  $shipments
     * @return array<int|string, Response>
     *
     * @throws RajaOngkirException
     */
    private function poolRequests(array $shipments, int $origin, string $courierParam, string $costPath): array
    {
        try {
            return Http::pool(fn ($pool) => array_map(
                fn (array $shipment, int|string $index) => $pool->as($index)
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->withHeaders(['key' => (string) config('services.rajaongkir.key')])
                    ->asForm()
                    ->post($this->url($costPath), [
                        'origin' => $origin,
                        'destination' => $shipment['destination_id'],
                        'weight' => $shipment['weight'],
                        'courier' => $courierParam,
                    ]),
                array_values($shipments),
                array_keys($shipments),
            ));
        } catch (ConnectionException $exception) {
            throw new RajaOngkirException('Tidak dapat terhubung ke API ongkir: '.$exception->getMessage(), previous: $exception);
        }
    }

    /**
     * Gabungkan hasil satu tujuan tanpa menduplikasi layanan yang sama.
     *
     * @param  array<int, array{code: string, service: string, description: string, cost: int, etd: string}>  $current
     * @param  array<int, array{code: string, service: string, description: string, cost: int, etd: string}>  $incoming
     * @return array<int, array{code: string, service: string, description: string, cost: int, etd: string}>
     */
    private function mergeDestinationResults(array $current, array $incoming): array
    {
        return collect($current)
            ->merge($incoming)
            ->unique(fn (array $service) => $service['code'].'|'.$service['service'])
            ->values()
            ->all();
    }

    /**
     * Apakah daftar layanan sudah memuat data dari ekspedisi yang dicari.
     *
     * @param  array<int, array{code: string, service: string, description: string, cost: int, etd: string}>  $services
     */
    private function hasCourier(array $services, string $courier): bool
    {
        return collect($services)->contains(fn (array $service) => $service['code'] === $courier);
    }

    /**
     * Key cache untuk kegagalan per rute (asal-tujuan-ekspedisi).
     */
    private function unavailableKey(int $origin, int $destination, string $courier): string
    {
        return sprintf('rajaongkir.unavailable.%d.%d.%s', $origin, $destination, $courier);
    }

    private function wasRecentlyUnavailable(int $origin, int $destination, string $courier): bool
    {
        return Cache::has($this->unavailableKey($origin, $destination, $courier));
    }

    private function markUnavailable(int $origin, int $destination, string $courier): void
    {
        Cache::put(
            $this->unavailableKey($origin, $destination, $courier),
            true,
            now()->addSeconds(self::UNAVAILABLE_TTL_SECONDS),
        );
    }

    /**
     * Ambil daftar sederhana [{id, name}] dari endpoint wilayah.
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @throws RajaOngkirException
     */
    private function fetchList(string $path): array
    {
        try {
            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->withHeaders(['key' => (string) config('services.rajaongkir.key')])
                ->get($this->url($path));
        } catch (ConnectionException $exception) {
            throw new RajaOngkirException('Tidak dapat terhubung ke API ongkir: '.$exception->getMessage(), previous: $exception);
        }

        if (! $response->successful() || $response->json('meta.status') !== 'success') {
            throw new RajaOngkirException($this->failureMessage($response, 'Data wilayah gagal dimuat.'));
        }

        return collect($response->json('data') ?? [])
            ->filter(fn ($item) => is_array($item) && isset($item['id'], $item['name']))
            ->values()
            ->all();
    }

    /**
     * Ubah respons hitung ongkir menjadi daftar layanan untuk satu tujuan.
     *
     * Saat ekspedisi tidak punya data untuk rute tersebut, API membalas
     * "Calculate Domestic Shipping Cost not found" (HTTP 400/404/200 — feed
     * tertentu bolong-nya pun fluktuatif). Kondisi itu bukan kegagalan sistem,
     * sehingga dikembalikan sebagai null agar pemanggil boleh mengulang; bila
     * percobaan habis, tujuan dianggap tanpa layanan (ekspedisi lain tetap
     * tersedia).
     *
     * Kegagalan lain (API key salah, kuota habis, dsb.) tetap melempar
     * exception supaya tertindak sebagai error nyata.
     *
     * @return array<int, array{code: string, service: string, description: string, cost: int, etd: string}>|null
     *
     * @throws RajaOngkirException
     */
    private function parseCostResponse(Response $response): ?array
    {
        if (! $response->successful() || $response->json('meta.status') !== 'success') {
            $message = $this->failureMessage($response, 'Estimasi ongkir gagal dihitung.');

            if (str_contains(strtolower($message), 'shipping cost not found')) {
                return null;
            }

            throw new RajaOngkirException($message);
        }

        $services = collect($response->json('data') ?? [])
            ->filter(fn ($service) => is_array($service) && isset($service['service']))
            ->map(fn (array $service) => [
                'code' => (string) ($service['code'] ?? ''),
                'service' => (string) $service['service'],
                'description' => (string) ($service['description'] ?? ''),
                'cost' => (int) ($service['cost'] ?? 0),
                'etd' => (string) ($service['etd'] ?? ''),
            ])
            ->values()
            ->all();

        return $services === [] ? null : $services;
    }

    private function failureMessage(Response $response, string $fallback): string
    {
        return (string) ($response->json('meta.message') ?: $fallback);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.rajaongkir.base_url'), '/').$path;
    }
}
