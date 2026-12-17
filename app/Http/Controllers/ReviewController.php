<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Book;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Book $book): RedirectResponse
    {
        $book->reviews()->create([
            'user_id' => Auth::id(),
            'rating' => $request->input('rating'),
            'comment' => $request->input('comment'),
        ]);

        return redirect()->route('books.show', $book)->with('success', 'レビューを投稿しました。');
    }

    public function like(Review $review): RedirectResponse
    {
        try {
            Auth::user()->likedReviews()->toggle($review->id);
        } catch (QueryException $e) {
            // 連打等でトグルが競合し、同じ組み合わせを2重にattachしようとした場合は無視する。
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }

        return back();
    }

    /**
     * レビュー編集フォームの表示・保存処理は Issue #7（レビュー編集画面）で実装する。
     * ここでは「編集」ボタンからの画面遷移（認可チェック含む）のみを扱う。
     */
    public function edit(Review $review): View
    {
        $this->authorize('update', $review);

        return view('reviews.edit', compact('review'));
    }

    public function update(): RedirectResponse
    {
        abort(501);
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        $book = $review->book;
        $review->delete();

        return redirect()->route('books.show', $book)->with('success', 'レビューを削除しました。');
    }
}
