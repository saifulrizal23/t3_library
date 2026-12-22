<?php

namespace App\Exceptions;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use RuntimeException;

class OpenLibraryException extends RuntimeException
{
    public static function fromHttp(RequestException|ConnectionException $exception, int $attempts): self
    {
        if ($exception instanceof ConnectionException) {
            return new self("Koneksi gagal atau timeout setelah {$attempts} percobaan: ".Str::limit($exception->getMessage(), 300), previous: $exception);
        }

        $body = Str::limit(Str::squish(strip_tags($exception->response->body())), 300);

        return new self("HTTP {$exception->response->status()} setelah {$attempts} percobaan: {$body}", previous: $exception);
    }
}
