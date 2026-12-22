<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSyncLogRequest;
use App\Models\SyncLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SyncLogController extends Controller
{
    public function index(): View
    {
        return view('sync-logs.index', ['logs' => SyncLog::latest('id')->paginate(15)]);
    }

    public function store(StoreSyncLogRequest $request): RedirectResponse
    {
        return to_route('sync-logs.show', $request->startSync());
    }

    public function show(SyncLog $syncLog): View
    {
        return view('sync-logs.show', ['log' => $syncLog->load('books')]);
    }
}
