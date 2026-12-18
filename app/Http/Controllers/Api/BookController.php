<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBookRequest;
use App\Http\Requests\Api\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'genre_id' => ['nullable', 'integer', 'exists:genres,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $books = Book::query()
            ->with('genres')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->when($validated['keyword'] ?? null, function ($query, $keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('title', 'like', "%{$keyword}%")
                        ->orWhere('author', 'like', "%{$keyword}%");
                });
            })
            ->when($validated['genre_id'] ?? null, function ($query, $genreId) {
                $query->whereHas('genres', fn ($query) => $query->where('genres.id', $genreId));
            })
            ->latest()
            ->paginate($validated['per_page'] ?? 10);

        return BookResource::collection($books);
    }

    public function show(Book $book): BookResource
    {
        $book->load(['genres', 'reviews']);

        return new BookResource($book);
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $genres = $request->safe()->only('genres')['genres'];

        $book = $this->saveWithIsbnConflictHandling(function () use ($request, $genres) {
            $book = Book::create([
                ...$request->safe()->except(['genres', 'user_id']),
                'created_by' => $request->validated('user_id'),
            ]);

            $book->genres()->sync($genres);

            return $book;
        });

        $book->load('genres');

        return (new BookResource($book))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $genres = $request->safe()->only('genres')['genres'];

        $this->saveWithIsbnConflictHandling(function () use ($request, $book, $genres) {
            $book->update($request->safe()->except(['genres', 'user_id']));
            $book->genres()->sync($genres);
        });

        $book->load(['genres', 'reviews']);

        return new BookResource($book);
    }

    public function destroy(Book $book): JsonResponse
    {
        $book->delete();

        return response()->json(null, 204);
    }

    /**
     * 書籍の作成・更新を1つのトランザクションで実行する。2件のリクエストがほぼ同時に届いた場合、
     * バリデーション通過直後に競合してISBNのUNIQUE制約違反になることがあるため、
     * その場合はフレンドリーなバリデーションエラーに変換する。
     */
    private function saveWithIsbnConflictHandling(callable $callback): mixed
    {
        try {
            return DB::transaction($callback);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'isbn' => 'このISBNは既に登録されています。',
                ]);
            }

            throw $e;
        }
    }
}
