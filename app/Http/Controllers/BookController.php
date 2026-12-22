<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $request->query('search');

        return view('books.index', [
            'books' => Book::search($search)->latest('id')->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('books.form', ['book' => new Book]);
    }

    public function store(BookRequest $request): RedirectResponse
    {
        $book = (new Book)->saveLocalEdit($request->validated());

        return to_route('books.show', $book)->with('status', 'Buku ditambahkan.');
    }

    public function show(Book $book): View
    {
        return view('books.show', ['book' => $book->load('syncLog')]);
    }

    public function edit(Book $book): View
    {
        return view('books.form', ['book' => $book]);
    }

    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $book->saveLocalEdit($request->validated());

        return to_route('books.show', $book)->with('status', 'Perubahan disimpan.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        $book->delete();

        return to_route('books.index')->with('status', 'Buku dihapus.');
    }
}
