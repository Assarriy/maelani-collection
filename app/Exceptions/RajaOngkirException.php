<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kegagalan berkomunikasi dengan API RajaOngkir (API key belum diset,
 * jaringan/timeout, atau respons API berstatus gagal).
 */
class RajaOngkirException extends RuntimeException
{
    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [
            'exception' => static::class,
            'message' => $this->getMessage(),
        ];
    }
}
