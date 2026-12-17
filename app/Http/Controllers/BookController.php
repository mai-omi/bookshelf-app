<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(): View
    {
        $books = Book::with('genres')->latest()->paginate(10);

        return view('books.index', compact('books'));
    }

    public function create(): View
    {
        $genres = Genre::orderBy('name')->get();

        return view('books.create', compact('genres'));
    }

    public function store(StoreBookRequest $request): RedirectResponse
    {
        $genres = $request->safe()->only('genres')['genres'];

        $book = $this->saveWithIsbnConflictHandling(function () use ($request, $genres) {
            $book = Book::create([
                ...$request->safe()->except('genres'),
                'created_by' => Auth::id(),
            ]);

            $book->genres()->sync($genres);

            return $book;
        });

        return redirect()->route('books.show', $book)->with('success', '書籍を登録しました。');
    }

    public function show(Book $book): View
    {
        $book->load(['genres', 'reviews.user', 'reviews.likedByUsers']);

        return view('books.show', compact('book'));
    }

    public function edit(Book $book): View
    {
        $this->authorize('update', $book);

        $genres = Genre::orderBy('name')->get();

        return view('books.edit', compact('book', 'genres'));
    }

    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $genres = $request->safe()->only('genres')['genres'];

        $this->saveWithIsbnConflictHandling(function () use ($request, $book, $genres) {
            $book->update($request->safe()->except('genres'));

            $book->genres()->sync($genres);
        });

        return redirect()->route('books.show', $book)->with('success', '書籍情報を更新しました。');
    }

    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        $book->delete();

        return redirect()->route('books.index')->with('success', '書籍を削除しました。');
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
