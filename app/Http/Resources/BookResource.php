<?php

namespace App\Http\Resources;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Book */
class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'title' => $this->title,
            'author_name' => $this->author_name,
            'first_publish_year' => $this->first_publish_year,
            'synced_at' => $this->synced_at?->toIso8601String(),
            'sync_log_id' => $this->sync_log_id,
        ];
    }
}
