<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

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

    /**
     * 書籍登録フォームの保存処理は Issue #5（書籍登録画面）で実装する。
     * ここでは「書籍を登録」ボタンからの画面遷移（受け入れ条件）を成立させるために
     * ルート名 books.store のみ用意している。
     */
    public function store(): RedirectResponse
    {
        abort(501);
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
