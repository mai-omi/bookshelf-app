<?php

namespace Tests\Feature\Ranking;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_the_ranking_page(): void
    {
        $response = $this->get('/ranking');

        $response->assertStatus(200);
    }

    public function test_authenticated_user_can_view_the_ranking_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/ranking');

        $response->assertStatus(200);
    }

    public function test_books_are_ordered_by_average_rating_descending(): void
    {
        $lowRatedBook = Book::factory()->create(['title' => '低評価の書籍']);
        Review::factory()->create(['book_id' => $lowRatedBook->id, 'rating' => 2]);

        $highRatedBook = Book::factory()->create(['title' => '高評価の書籍']);
        Review::factory()->create(['book_id' => $highRatedBook->id, 'rating' => 5]);

        $response = $this->get('/ranking');

        $response->assertStatus(200);
        $response->assertViewHas('rankedBooks', function ($rankedBooks) use ($highRatedBook, $lowRatedBook) {
            return $rankedBooks->pluck('id')->all() === [$highRatedBook->id, $lowRatedBook->id];
        });
    }

    public function test_books_without_reviews_are_excluded(): void
    {
        $reviewedBook = Book::factory()->create(['title' => 'レビューあり書籍']);
        Review::factory()->create(['book_id' => $reviewedBook->id, 'rating' => 3]);

        Book::factory()->create(['title' => 'レビューなし書籍']);

        $response = $this->get('/ranking');

        $response->assertViewHas('rankedBooks', function ($rankedBooks) {
            return $rankedBooks->count() === 1;
        });
        $response->assertSee('レビューあり書籍');
        $response->assertDontSee('レビューなし書籍');
    }

    public function test_only_top_ten_books_are_shown(): void
    {
        foreach (range(1, 11) as $i) {
            $book = Book::factory()->create();
            Review::factory()->create(['book_id' => $book->id, 'rating' => ($i % 5) + 1]);
        }

        $response = $this->get('/ranking');

        $response->assertViewHas('rankedBooks', function ($rankedBooks) {
            return $rankedBooks->count() === 10;
        });
    }

    public function test_empty_state_message_is_shown_when_no_book_has_reviews(): void
    {
        Book::factory()->create();

        $response = $this->get('/ranking');

        $response->assertStatus(200);
        $response->assertSee('まだレビューが投稿された書籍がありません。');
    }

    public function test_average_rating_and_review_count_are_displayed(): void
    {
        $book = Book::factory()->create(['title' => '平均評価表示確認用書籍']);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 4]);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 2]);

        $response = $this->get('/ranking');

        $response->assertStatus(200);
        $response->assertSee('3.00');
        $response->assertSee('2件のレビュー');
    }

    public function test_book_title_links_to_the_book_detail_page(): void
    {
        $book = Book::factory()->create();
        Review::factory()->create(['book_id' => $book->id, 'rating' => 5]);

        $response = $this->get('/ranking');

        $response->assertSee(route('books.show', $book), false);
    }
}
