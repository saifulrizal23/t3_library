<?php

namespace App\Models;

use Database\Factories\SyncLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['keyword', 'started_at', 'finished_at', 'total_fetched', 'total_inserted', 'total_updated', 'error_message'])]
class SyncLog extends Model
{
    /** @use HasFactory<SyncLogFactory> */
    use HasFactory;

    protected $attributes = [
        'total_fetched' => 0,
        'total_inserted' => 0,
        'total_updated' => 0,
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** Buku yang terakhir ditulis oleh proses ini. */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /** Status diturunkan dari kolom waktu dan error, jadi tidak bisa bertentangan dengan isinya. */
    protected function status(): Attribute
    {
        return Attribute::get(fn (): string => match (true) {
            $this->finished_at !== null && $this->error_message !== null => 'gagal',
            $this->finished_at !== null => 'berhasil',
            $this->started_at !== null => 'berjalan',
            default => 'antre',
        });
    }

    /** Data yang diambil tetapi tidak ditulis: kalah konflik, ganda, atau tidak lengkap. */
    protected function totalSkipped(): Attribute
    {
        return Attribute::get(fn (): int => $this->total_fetched - $this->total_inserted - $this->total_updated);
    }
}
