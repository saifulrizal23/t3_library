<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return BookResource::collection(
            Book::search($request->query('search'))->latest('id')->paginate(15)->withQueryString()
        );
    }

    public function store(BookRequest $request): JsonResponse
    {
        $book = (new Book)->saveLocalEdit($request->validated());

        return BookResource::make($book)->response()
            ->setStatusCode(201)
            ->header('Location', route('api.books.show', $book));
    }

    public function show(Book $book): BookResource
    {
        return BookResource::make($book);
    }

    public function update(BookRequest $request, Book $book): BookResource
    {
        return BookResource::make($book->saveLocalEdit($request->validated()));
    }

    public function destroy(Book $book): Response
    {
        $book->delete();

        return response()->noContent();
    }
}
