<?php

namespace App\Services;

use App\Exceptions\OpenLibraryException;
use App\Models\Book;
use App\Models\SyncLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class BookSyncService
{
    public function __construct(private OpenLibraryClient $client) {}

    /** Jalankan satu proses sinkronisasi dan catat hasilnya, termasuk bila gagal. */
    public function run(SyncLog $log, int $limit): void
    {
        $log->update(['started_at' => now()]);

        try {
            // Diambil sebelum permintaan dikirim: edit lokal yang terjadi selama menunggu dianggap lebih baru.
            $fetchedAt = now()->startOfSecond();
            $docs = $this->client->search($log->keyword, $limit);
            $log->update(['total_fetched' => count($docs)]);

            // Data buku dan jumlah di log ditulis bersama, atau batal bersama.
            DB::transaction(fn () => $this->store($docs, $log, $fetchedAt), attempts: 3);
        } catch (OpenLibraryException $exception) {
            $this->fail($log, $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->fail($log, 'Kesalahan internal saat menyimpan data. Rinciannya ada di log aplikasi.');
        }
    }

    /** @param list<mixed> $docs */
    private function store(array $docs, SyncLog $log, CarbonInterface $fetchedAt): void
    {
        $inserted = 0;
        $updated = 0;

        foreach ($docs as $doc) {
            $attributes = $this->map($doc);

            if ($attributes === null) {
                continue;
            }

            $book = Book::where('external_id', $attributes['external_id'])->lockForUpdate()->first();

            if ($book && ! $this->incomingWins($book, $fetchedAt)) {
                continue;
            }

            $book ? $updated++ : $inserted++;

            $book ??= new Book;
            $book->fill([...$attributes, 'synced_at' => $fetchedAt]);
            $book->syncLog()->associate($log);
            $book->save();
        }

        $log->fresh()->update([
            'total_inserted' => $inserted,
            'total_updated' => $updated,
            'finished_at' => now(),
        ]);
    }

    /** Last-write-wins: data masuk hanya menang bila synced_at-nya lebih baru. Bila sama, data lokal bertahan. */
    private function incomingWins(Book $book, CarbonInterface $fetchedAt): bool
    {
        return $book->synced_at === null || $fetchedAt->isAfter($book->synced_at);
    }

    /**
     * Petakan satu dokumen Open Library ke kolom tabel books.
     *
     * @return array{external_id: string, title: string, author_name: ?string, first_publish_year: ?int}|null
     */
    private function map(mixed $doc): ?array
    {
        $workKey = $doc['key'] ?? null;
        $title = $doc['title'] ?? null;

        if (! is_string($workKey) || ! preg_match('#^/works/OL\d+W$#', $workKey) || ! is_string($title) || trim($title) === '') {
            return null;
        }

        $authors = implode(', ', array_filter((array) ($doc['author_name'] ?? []), is_string(...)));
        $year = $doc['first_publish_year'] ?? null;

        return [
            'external_id' => $workKey,
            'title' => Str::limit(trim($title), 497),
            'author_name' => $authors === '' ? null : Str::limit($authors, 497),
            'first_publish_year' => is_int($year) && $year > 0 && $year <= 9999 ? $year : null,
        ];
    }

    private function fail(SyncLog $log, string $message): void
    {
        $log->update(['finished_at' => now(), 'error_message' => $message]);
    }
}
