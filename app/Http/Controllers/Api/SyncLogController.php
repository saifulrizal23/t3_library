<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSyncLogRequest;
use App\Http\Resources\SyncLogResource;
use App\Models\SyncLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SyncLogController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return SyncLogResource::collection(SyncLog::latest('id')->paginate(15));
    }

    /** 202: proses diterima dan berjalan di antrean. Hasilnya dibaca lewat URL di header Location. */
    public function store(StoreSyncLogRequest $request): JsonResponse
    {
        $syncLog = $request->startSync();

        return SyncLogResource::make($syncLog->refresh())->response()
            ->setStatusCode(202)
            ->header('Location', route('api.sync-logs.show', $syncLog));
    }

    public function show(SyncLog $syncLog): SyncLogResource
    {
        return SyncLogResource::make($syncLog->load('books'));
    }
}
