<?php

namespace App\Http\Requests;

use App\Jobs\SyncBooksJob;
use App\Models\SyncLog;
use Illuminate\Foundation\Http\FormRequest;

class StoreSyncLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'keyword' => ['required', 'string', 'min:3', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['keyword' => 'kata kunci', 'limit' => 'jumlah data'];
    }

    /** Catat proses baru lalu kirim job-nya ke antrean. */
    public function startSync(): SyncLog
    {
        $syncLog = SyncLog::create(['keyword' => $this->validated('keyword')]);
        SyncBooksJob::dispatch($syncLog, (int) ($this->validated('limit') ?? 20));

        return $syncLog;
    }
}
