<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\SyncLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_buku_dapat_dikelola_lewat_halaman_web(): void
    {
        $this->post('/books', ['title' => 'Bumi Manusia'])->assertRedirect();
        $book = Book::sole();

        $this->get('/books')->assertOk()->assertSee('Bumi Manusia');
        $this->get("/books/{$book->id}/edit")->assertOk();
        $this->put("/books/{$book->id}", ['title' => 'Anak Semua Bangsa'])->assertRedirect("/books/{$book->id}");
        $this->get("/books/{$book->id}")->assertSee('Anak Semua Bangsa');
        $this->delete("/books/{$book->id}")->assertRedirect('/books');
        $this->assertDatabaseEmpty('books');
    }

    public function test_judul_kosong_menampilkan_pesan_bahasa_indonesia(): void
    {
        $this->post('/books', [])->assertSessionHasErrors(['title' => 'Kolom judul wajib diisi.']);
    }

    public function test_judul_berisi_html_ditampilkan_sebagai_teks(): void
    {
        Book::factory()->create(['title' => '<script>alert(1)</script>']);

        $this->get('/books')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_halaman_sinkronisasi_menampilkan_error_dari_log(): void
    {
        $log = SyncLog::factory()->create(['started_at' => now(), 'finished_at' => now(), 'error_message' => 'HTTP 429 setelah 4 percobaan']);

        $this->get('/sync-logs')->assertOk()->assertSee('gagal');
        $this->get("/sync-logs/{$log->id}")->assertOk()->assertSee('HTTP 429 setelah 4 percobaan');
    }
}
