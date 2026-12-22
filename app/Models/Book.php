<?php

namespace App\Models;

use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

#[Fillable(['external_id', 'title', 'author_name', 'first_publish_year', 'synced_at'])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'first_publish_year' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    /** Proses sinkronisasi yang terakhir menulis buku ini. */
    public function syncLog(): BelongsTo
    {
        return $this->belongsTo(SyncLog::class);
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(fn (Builder $q) => $q
            ->where('title', 'like', $like)
            ->orWhere('author_name', 'like', $like));
    }

    /**
     * Simpan perubahan dari pengguna lokal. Untuk buku yang terhubung ke Open Library,
     * synced_at ikut maju agar sinkronisasi yang datanya lebih tua tidak menimpanya.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveLocalEdit(array $data): self
    {
        $this->fill(Arr::except($data, 'synced_at'));
        // Klien boleh mengirim zona waktu apa pun, sedangkan kolom menyimpan waktu aplikasi.
        $version = Carbon::parse($data['synced_at'] ?? now())->setTimezone(config('app.timezone'));
        $this->synced_at = $this->external_id ? $version : null;
        $this->syncLog()->dissociate();
        $this->save();

        return $this;
    }
}
