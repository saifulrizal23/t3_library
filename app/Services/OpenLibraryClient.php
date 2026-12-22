<?php

namespace App\Services;

use App\Exceptions\OpenLibraryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class OpenLibraryClient
{
    private const MAX_ATTEMPTS = 4;

    private const MAX_WAIT_SECONDS = 30;

    /**
     * Cari buku di Open Library Search API.
     *
     * @return list<mixed>
     *
     * @throws OpenLibraryException
     */
    public function search(string $keyword, int $limit): array
    {
        $attempts = 0;

        try {
            $response = Http::baseUrl(config('services.open_library.base_url'))
                ->withUserAgent(config('services.open_library.user_agent'))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(config('services.open_library.timeout'))
                ->beforeSending(function () use (&$attempts): void {
                    $attempts++;
                })
                ->retry(self::MAX_ATTEMPTS, $this->waitMilliseconds(...), $this->isTemporary(...))
                ->get('/search.json', [
                    'q' => $keyword,
                    'limit' => $limit,
                    'fields' => 'key,title,author_name,first_publish_year',
                ]);
        } catch (RequestException|ConnectionException $exception) {
            throw OpenLibraryException::fromHttp($exception, $attempts);
        }

        $docs = $response->json('docs');

        if (! is_array($docs)) {
            throw new OpenLibraryException('Respons Open Library tidak memuat daftar docs yang valid.');
        }

        return array_values($docs);
    }

    /** Hanya gangguan sementara yang dicoba ulang. Kesalahan 4xx lain akan tetap gagal. */
    private function isTemporary(Throwable $exception): bool
    {
        return $exception instanceof ConnectionException
            || ($exception instanceof RequestException
                && ($exception->response->status() === 429 || $exception->response->serverError()));
    }

    /** Ikuti Retry-After bila ada. Selain itu gunakan backoff eksponensial 1, 2, lalu 4 detik. */
    private function waitMilliseconds(int $attempt, Throwable $exception): int
    {
        $seconds = 2 ** ($attempt - 1);
        $retryAfter = $exception instanceof RequestException ? $exception->response->header('Retry-After') : '';

        if (is_numeric($retryAfter)) {
            $seconds = (int) $retryAfter;
        } elseif ($retryAfter !== '' && ($timestamp = strtotime($retryAfter)) !== false) {
            $seconds = $timestamp - Carbon::now()->getTimestamp();
        }

        return max(1, min($seconds, self::MAX_WAIT_SECONDS)) * 1000;
    }
}
