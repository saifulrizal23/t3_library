@extends('layout')
@section('title', $book->title)
@section('content')
    <h1>{{ $book->title }}</h1>
    <p class="lead">{{ $book->author_name ?? 'Penulis tidak diketahui' }}</p>
    <div class="card">
        <dl>
            <dt>Tahun terbit pertama</dt><dd>{{ $book->first_publish_year ?? 'Tidak diketahui' }}</dd>
            <dt>ID Open Library</dt>
            <dd>@if ($book->external_id)<a href="https://openlibrary.org{{ $book->external_id }}" rel="noopener noreferrer" target="_blank">{{ $book->external_id }}</a>@else Tidak terhubung @endif</dd>
            <dt>Versi data (synced_at)</dt><dd>{{ $book->synced_at?->format('d/m/Y H:i:s') ?? 'Belum pernah sinkron' }}</dd>
            <dt>Terakhir ditulis oleh</dt>
            <dd>@if ($book->syncLog && Route::has('sync-logs.show'))<a href="{{ route('sync-logs.show', $book->syncLog) }}">Sinkronisasi #{{ $book->syncLog->id }}</a>@else Pengguna lokal @endif</dd>
        </dl>
    </div>
    <div class="inline" style="margin-top:18px">
        <a class="btn" href="{{ route('books.edit', $book) }}">Ubah</a>
        <form method="post" action="{{ route('books.destroy', $book) }}" onsubmit="return confirm('Hapus buku ini dari katalog?')">
            @csrf @method('DELETE')
            <button class="btn danger">Hapus</button>
        </form>
    </div>
@endsection
