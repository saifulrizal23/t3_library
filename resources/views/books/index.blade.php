@extends('layout')
@section('title', 'Daftar buku')
@section('content')
    <h1>Daftar buku</h1>
    <p class="lead">{{ $books->total() }} buku{{ $search ? ' cocok dengan "'.$search.'"' : ' dalam katalog' }}</p>
    <div class="bar">
        <form class="inline" method="get" role="search">
            <input type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Judul atau penulis" aria-label="Cari buku" style="width:260px">
            <button class="btn ghost">Cari</button>
        </form>
        <a class="btn" href="{{ route('books.create') }}">Tambah buku</a>
    </div>
    @if ($books->isEmpty())
        <div class="card empty">{{ $search ? 'Tidak ada buku yang cocok. Coba kata kunci lain.' : 'Katalog masih kosong. Tambahkan buku atau ambil data lewat halaman Sinkronisasi.' }}</div>
    @else
        @include('books.table')
        @include('pager', ['items' => $books])
    @endif
@endsection
