@extends('layout')
@section('title', $book->exists ? 'Ubah buku' : 'Tambah buku')
@section('content')
    <h1>{{ $book->exists ? 'Ubah buku' : 'Tambah buku' }}</h1>
    <p class="lead">Hanya judul yang wajib diisi.</p>
    <form class="card" method="post" action="{{ $book->exists ? route('books.update', $book) : route('books.store') }}">
        @csrf
        @if ($book->exists) @method('PUT') @endif
        @foreach ([
            'title' => ['Judul', 'text', null],
            'author_name' => ['Penulis', 'text', 'Pisahkan beberapa penulis dengan koma.'],
            'first_publish_year' => ['Tahun terbit pertama', 'number', null],
            'external_id' => ['ID Open Library', 'text', 'Contoh: /works/OL22070359W. Kosongkan untuk buku yang hanya ada di katalog lokal.'],
        ] as $name => [$label, $type, $hint])
            <div class="field">
                <label for="{{ $name }}">{{ $label }}</label>
                <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $book->$name) }}" @required($name === 'title')>
                @if ($hint)<p class="hint">{{ $hint }}</p>@endif
                @error($name)<p class="err" role="alert">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <button class="btn">Simpan</button>
        <a class="btn ghost" href="{{ $book->exists ? route('books.show', $book) : route('books.index') }}">Batal</a>
    </form>
@endsection
