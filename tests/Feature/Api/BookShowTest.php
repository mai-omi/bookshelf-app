<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_book_detail_with_genres_and_reviews(): void
    {
        $genre = Genre::factory()->create(['name' => 'SF']);
        $book = Book::factory()->create(['title' => '銀河鉄道の夜']);
        $book->genres()->attach($genre);
        $reviewer = User::factory()->create(['name' => '山田太郎']);
        $review = Review::factory()->create([
            'book_id' => $book->id,
            'user_id' => $reviewer->id,
            'rating' => 5,
            'comment' => 'とても良い本でした。',
        ]);

        $response = $this->getJson(route('api.v1.books.show', $book));

        $response->assertOk();
        $response->assertJsonPath('data.id', $book->id);
        $response->assertJsonPath('data.title', '銀河鉄道の夜');
        $response->assertJsonPath('data.genres.0.name', 'SF');
        $response->assertJsonPath('data.reviews.0.id', $review->id);
        $response->assertJsonPath('data.reviews.0.user_name', '山田太郎');
        $response->assertJsonPath('data.reviews.0.comment', 'とても良い本でした。');
        $response->assertJsonPath('data.reviews.0.created_at', $review->created_at->toJSON());
        $response->assertJsonMissingPath('data.reviews.0.user_id');
        $response->assertJsonPath('data.average_rating', 5);
        $response->assertJsonPath('data.review_count', 1);
    }

    public function test_returns_404_for_nonexistent_book(): void
    {
        $response = $this->getJson('/api/v1/books/99999');

        $response->assertStatus(404);
        $response->assertExactJson(['error' => '書籍が見つかりませんでした。']);
    }
}
