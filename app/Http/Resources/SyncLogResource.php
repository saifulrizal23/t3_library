<?php

namespace App\Http\Resources;

use App\Models\SyncLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SyncLog */
class SyncLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'keyword' => $this->keyword,
            'status' => $this->status,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'total_fetched' => $this->total_fetched,
            'total_inserted' => $this->total_inserted,
            'total_updated' => $this->total_updated,
            'total_skipped' => $this->total_skipped,
            'error_message' => $this->error_message,
            'books' => BookResource::collection($this->whenLoaded('books')),
        ];
    }
}
