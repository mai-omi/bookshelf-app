<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    public function toggle(Book $book): RedirectResponse
    {
        try {
            Auth::user()->favoriteBooks()->toggle($book->id);
        } catch (QueryException $e) {
            // 連打等でトグルが競合し、同じ組み合わせを2重にattachしようとした場合は無視する。
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }

        return back();
    }
}
