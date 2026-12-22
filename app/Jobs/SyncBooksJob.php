<?php

namespace App\Jobs;

use App\Models\SyncLog;
use App\Services\BookSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SyncBooksJob implements ShouldQueue
{
    use Queueable;

    /** Percobaan ulang ditangani OpenLibraryClient, jadi satu job selalu berarti satu baris log. */
    public int $tries = 1;

    /** Harus lebih kecil daripada DB_QUEUE_RETRY_AFTER. */
    public int $timeout = 200;

    public function __construct(public SyncLog $syncLog, public int $limit) {}

    public function handle(BookSyncService $service): void
    {
        $service->run($this->syncLog, $this->limit);
    }

    /** Tutup log bila worker berhenti sebelum service sempat mencatat hasil. */
    public function failed(?Throwable $exception): void
    {
        $this->syncLog->newQuery()
            ->whereKey($this->syncLog->getKey())
            ->whereNull('finished_at')
            ->update(['finished_at' => now(), 'error_message' => 'Proses sinkronisasi terhenti sebelum selesai.']);
    }
}
