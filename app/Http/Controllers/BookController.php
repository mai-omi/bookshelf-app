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
        $book->load('genres');

        return view('books.detail', compact('book'));
    }
}
