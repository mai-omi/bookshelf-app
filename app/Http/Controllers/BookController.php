<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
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

        try {
            $book = DB::transaction(function () use ($request, $genres) {
                $book = Book::create([
                    ...$request->safe()->except('genres'),
                    'created_by' => Auth::id(),
                ]);

                $book->genres()->sync($genres);

                return $book;
            });
        } catch (QueryException $e) {
            // 2件のリクエストがほぼ同時に届いた場合、バリデーション通過直後に競合して
            // DBのUNIQUE制約違反になることがある。その場合もフレンドリーなメッセージに変換する。
            if ($e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'isbn' => 'このISBNは既に登録されています。',
                ]);
            }

            throw $e;
        }

        return redirect()->route('books.show', $book)->with('success', '書籍を登録しました。');
    }

    public function show(Book $book): View
    {
        $book->load(['genres', 'reviews.user', 'reviews.likedByUsers']);

        return view('books.show', compact('book'));
    }

    /**
     * 書籍編集フォームの表示・保存処理は Issue #6（書籍編集画面）で実装する。
     * ここでは詳細画面の「編集」ボタンからの画面遷移（認可チェック含む）のみを扱う。
     */
    public function edit(Book $book): View
    {
        $this->authorize('update', $book);

        $genres = Genre::orderBy('name')->get();

        return view('books.edit', compact('book', 'genres'));
    }

    public function update(): RedirectResponse
    {
        abort(501);
    }

    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        $book->delete();

        return redirect()->route('books.index')->with('success', '書籍を削除しました。');
    }
}
