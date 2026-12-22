<?php

namespace Tests\Feature;

use App\Jobs\SyncBooksJob;
use App\Models\Book;
use App\Models\SyncLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class BookSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Sleep::fake();
    }

    /** @param array<string, mixed> $changes */
    private function doc(array $changes = []): array
    {
        return [...['key' => '/works/OL1W', 'title' => 'Laravel', 'author_name' => ['Ani', 'Budi'], 'first_publish_year' => 2019], ...$changes];
    }

    private function sync(): SyncLog
    {
        $id = $this->postJson('/api/sync-logs', ['keyword' => 'laravel', 'limit' => 10])->assertAccepted()->json('data.id');

        return SyncLog::findOrFail($id);
    }

    private function assertTotals(SyncLog $log, int $fetched, int $inserted, int $updated): void
    {
        $this->assertSame([$fetched, $inserted, $updated], [$log->total_fetched, $log->total_inserted, $log->total_updated]);
    }

    public function test_permintaan_sinkronisasi_masuk_antrean(): void
    {
        Queue::fake();

        $this->assertSame('antre', $this->sync()->status);
        Queue::assertPushed(SyncBooksJob::class, fn (SyncBooksJob $job): bool => $job->limit === 10);
    }

    public function test_kata_kunci_terlalu_pendek_ditolak(): void
    {
        $this->postJson('/api/sync-logs', ['keyword' => 'a', 'limit' => 500])
            ->assertJsonValidationErrors(['keyword', 'limit']);
        $this->assertDatabaseEmpty('sync_logs');
    }

    public function test_data_baru_dipetakan_dan_terhubung_ke_log(): void
    {
        Http::fake(['*' => Http::response(['docs' => [$this->doc()]])]);

        $log = $this->sync();

        $this->assertSame('berhasil', $log->status);
        $this->assertTotals($log, 1, 1, 0);
        $book = $log->books()->sole();
        $this->assertSame(['/works/OL1W', 'Laravel', 'Ani, Budi', 2019], [$book->external_id, $book->title, $book->author_name, $book->first_publish_year]);
        $this->assertTrue($book->syncLog->is($log));
        Http::assertSent(fn (Request $request): bool => $request['q'] === 'laravel' && (int) $request['limit'] === 10);
    }

    public function test_sinkronisasi_ulang_memperbarui_tanpa_duplikasi(): void
    {
        Http::fakeSequence()->push(['docs' => [$this->doc()]])->push(['docs' => [$this->doc(['title' => 'Laravel Edisi 2'])]]);

        $this->sync();
        $this->travel(1)->minutes();
        $log = $this->sync();

        $this->assertTotals($log, 1, 0, 1);
        $this->assertSame('Laravel Edisi 2', Book::sole()->title);
    }

    public function test_data_lokal_dengan_synced_at_lebih_baru_dipertahankan(): void
    {
        Http::fake(['*' => Http::response(['docs' => [$this->doc()]])]);
        Book::factory()->create(['external_id' => '/works/OL1W', 'title' => 'Versi lokal', 'synced_at' => now()->addMinutes(2)]);

        $log = $this->sync();

        $this->assertTotals($log, 1, 0, 0);
        $this->assertSame(1, $log->total_skipped);
        $this->assertSame('Versi lokal', Book::sole()->title);
    }

    public function test_edit_lokal_selama_permintaan_berjalan_tidak_tertimpa(): void
    {
        $book = Book::factory()->create(['external_id' => '/works/OL1W', 'synced_at' => now()->subDay()]);
        Http::fake(function () use ($book) {
            $this->travel(5)->seconds();
            $book->saveLocalEdit(['title' => 'Edit saat menunggu']);

            return Http::response(['docs' => [$this->doc()]]);
        });

        $this->sync();

        $this->assertSame('Edit saat menunggu', $book->fresh()->title);
    }

    public function test_dokumen_ganda_atau_tidak_lengkap_dilewati(): void
    {
        Http::fake(['*' => Http::response(['docs' => [
            $this->doc(), $this->doc(), $this->doc(['key' => '/works/OL2W', 'title' => null]), $this->doc(['key' => '/authors/OL3A']), 'rusak',
            ['key' => '/works/OL4W', 'title' => 'Tanpa penulis dan tahun'],
        ]])]);

        $log = $this->sync();

        $this->assertTotals($log, 6, 2, 0);
        $this->assertSame(4, $log->total_skipped);
    }

    public function test_http_429_dicoba_ulang_sesuai_retry_after_lalu_berhasil(): void
    {
        Http::fakeSequence()->push('', 429, ['Retry-After' => '7'])->push('', 429)->push(['docs' => [$this->doc()]]);

        $log = $this->sync();

        $this->assertSame('berhasil', $log->status);
        Sleep::assertSequence([Sleep::for(7000)->milliseconds(), Sleep::for(2000)->milliseconds()]);
    }

    public function test_http_429_terus_menerus_dicatat_sebagai_gagal(): void
    {
        Http::fake(['*' => Http::response('Too Many Requests', 429)]);

        $log = $this->sync();

        $this->assertSame('gagal', $log->status);
        $this->assertSame('HTTP 429 setelah 4 percobaan: Too Many Requests', $log->error_message);
        Http::assertSentCount(4);
        $this->assertDatabaseEmpty('books');
    }

    public function test_timeout_dicatat_setelah_percobaan_habis(): void
    {
        Http::fake(['*' => Http::failedConnection('Operation timed out')]);

        $this->assertSame('Koneksi gagal atau timeout setelah 4 percobaan: Operation timed out', $this->sync()->error_message);
    }

    public function test_http_400_langsung_gagal_tanpa_percobaan_ulang(): void
    {
        Http::fake(['*' => Http::response('Bad Request', 400)]);

        $this->assertStringStartsWith('HTTP 400 setelah 1 percobaan', $this->sync()->error_message);
        Http::assertSentCount(1);
    }

    public function test_respons_tanpa_docs_dicatat_sebagai_gagal(): void
    {
        Http::fake(['*' => Http::response('<html>pemeliharaan</html>')]);

        $this->assertSame('gagal', $this->sync()->status);
    }

    public function test_kegagalan_di_tengah_penyimpanan_membatalkan_semua_buku(): void
    {
        Http::fake(['*' => Http::response(['docs' => [$this->doc(), $this->doc(['key' => '/works/OL2W'])]])]);
        Book::creating(function (Book $book): void {
            if ($book->external_id === '/works/OL2W') {
                throw new \RuntimeException('rahasia internal');
            }
        });

        $log = $this->sync();

        $this->assertSame('gagal', $log->status);
        $this->assertStringNotContainsString('rahasia', $log->error_message);
        $this->assertTotals($log, 2, 0, 0);
        $this->assertDatabaseEmpty('books');
    }

    public function test_job_yang_terhenti_menutup_log(): void
    {
        $log = SyncLog::factory()->create(['started_at' => now()]);

        (new SyncBooksJob($log, 10))->failed(null);

        $this->assertSame('gagal', $log->fresh()->status);
    }
}
