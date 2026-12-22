@extends('layout')
@section('title', 'Sinkronisasi')
@if ($logs->contains(fn ($log) => $log->finished_at === null))
    @push('head')<meta http-equiv="refresh" content="5">@endpush
@endif
@section('content')
    <h1>Sinkronisasi</h1>
    <p class="lead">Ambil data buku dari Open Library dan simpan ke katalog lokal.</p>
    <form class="card inline" method="post" action="{{ route('sync-logs.store') }}">
        @csrf
        <div>
            <label for="keyword">Kata kunci</label>
            <input id="keyword" name="keyword" value="{{ old('keyword', 'laravel') }}" minlength="3" maxlength="100" required>
        </div>
        <div>
            <label for="limit">Jumlah data (1–100)</label>
            <input id="limit" name="limit" type="number" min="1" max="100" value="{{ old('limit', 20) }}">
        </div>
        <button class="btn">Mulai sinkronisasi</button>
        @foreach ($errors->all() as $error)<p class="err" role="alert" style="width:100%">{{ $error }}</p>@endforeach
    </form>
    <h2>Riwayat</h2>
    @if ($logs->isEmpty())
        <div class="card empty">Belum ada proses sinkronisasi.</div>
    @else
        <div class="scroll">
            <table>
                <thead><tr><th>Proses</th><th>Kata kunci</th><th>Status</th><th>Mulai</th><th class="num">Diambil</th><th class="num">Baru</th><th class="num">Diperbarui</th><th class="num">Dilewati</th></tr></thead>
                <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td><a href="{{ route('sync-logs.show', $log) }}">#{{ $log->id }}</a></td>
                        <td>{{ $log->keyword }}</td>
                        <td><span class="tag {{ $log->status }}">{{ $log->status }}</span></td>
                        <td class="nowrap">{{ $log->started_at?->format('d/m/Y H:i:s') ?? '–' }}</td>
                        <td class="num">{{ $log->total_fetched }}</td><td class="num">{{ $log->total_inserted }}</td>
                        <td class="num">{{ $log->total_updated }}</td><td class="num">{{ $log->total_skipped }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('pager', ['items' => $logs])
    @endif
@endsection
