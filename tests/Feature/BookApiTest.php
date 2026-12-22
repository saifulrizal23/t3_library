<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_buku_dapat_dibuat_dibaca_diubah_dan_dihapus(): void
    {
        $response = $this->postJson('/api/books', ['title' => 'Laskar Pelangi', 'author_name' => 'Andrea Hirata', 'first_publish_year' => 2005])
            ->assertCreated()
            ->assertJsonPath('data.synced_at', null);
        $url = '/api/books/'.$response->json('data.id');
        $response->assertHeader('Location', url($url));

        $this->getJson($url)->assertOk()->assertJsonPath('data.title', 'Laskar Pelangi');
        $this->putJson($url, ['title' => 'Sang Pemimpi'])->assertOk()->assertJsonPath('data.title', 'Sang Pemimpi');
        $this->patchJson($url, ['first_publish_year' => 2006])->assertOk()->assertJsonPath('data.title', 'Sang Pemimpi');
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
    }

    public function test_input_tidak_valid_ditolak(): void
    {
        Book::factory()->create(['external_id' => '/works/OL1W']);

        $this->postJson('/api/books', ['external_id' => '/works/OL1W', 'first_publish_year' => 9999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'external_id', 'first_publish_year']);
        $this->postJson('/api/books', ['title' => 'A', 'external_id' => 'javascript:alert(1)'])
            ->assertJsonValidationErrors('external_id');
        $this->postJson('/api/books', ['title' => 'A', 'synced_at' => now()->addYear()->toIso8601String()])
            ->assertJsonValidationErrors('synced_at');
    }

    public function test_synced_at_dari_zona_waktu_lain_menunjuk_waktu_yang_sama(): void
    {
        $sent = now()->subHour()->startOfSecond();

        $id = $this->postJson('/api/books', ['title' => 'A', 'external_id' => '/works/OL2W', 'synced_at' => $sent->copy()->utc()->toIso8601String()])
            ->assertCreated()->json('data.id');

        $this->assertTrue(Book::find($id)->synced_at->equalTo($sent));
    }

    public function test_pencarian_memperlakukan_tanda_persen_sebagai_teks(): void
    {
        Book::factory()->create(['title' => 'Diskon 100% Nyata']);
        Book::factory()->create(['title' => 'Buku Lain']);

        $this->getJson('/api/books?search='.urlencode('%'))->assertOk()->assertJsonCount(1, 'data');
    }
}
