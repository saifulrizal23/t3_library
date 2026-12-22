@extends('layout')
@section('title', 'Sinkronisasi #'.$log->id)
@if ($log->finished_at === null)
    @push('head')<meta http-equiv="refresh" content="3">@endpush
@endif
@section('content')
    <h1>Sinkronisasi #{{ $log->id }}</h1>
    <p class="lead">Kata kunci "{{ $log->keyword }}" <span class="tag {{ $log->status }}">{{ $log->status }}</span></p>
    @if ($log->status === 'antre')
        <p class="note">Menunggu worker antrean. Bila tidak bergerak, jalankan <code>php artisan queue:work</code> di terminal.</p>
    @endif
    @if ($log->error_message)
        <p class="note bad" role="alert">{{ $log->error_message }}</p>
    @endif
    <div class="card">
        <dl>
            <dt>Mulai</dt><dd>{{ $log->started_at?->format('d/m/Y H:i:s') ?? '–' }}</dd>
            <dt>Selesai</dt><dd>{{ $log->finished_at?->format('d/m/Y H:i:s') ?? '–' }}</dd>
            <dt>Data diambil</dt><dd>{{ $log->total_fetched }}</dd>
            <dt>Data baru</dt><dd>{{ $log->total_inserted }}</dd>
            <dt>Data diperbarui</dt><dd>{{ $log->total_updated }}</dd>
            <dt>Data dilewati</dt><dd>{{ $log->total_skipped }}</dd>
        </dl>
    </div>
    @if ($log->books->isNotEmpty())
        <h2>Buku yang terakhir ditulis proses ini</h2>
        @include('books.table', ['books' => $log->books])
    @endif
@endsection
