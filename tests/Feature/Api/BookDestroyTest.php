<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookDestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_delete_a_book(): void
    {
        $book = Book::factory()->create();

        $response = $this->deleteJson(route('api.v1.books.destroy', $book));

        $response->assertStatus(204);
        $response->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_deleting_a_book_also_removes_related_reviews_favorites_and_genre_links(): void
    {
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);
        $reviewer = User::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id, 'user_id' => $reviewer->id]);
        $favoritingUser = User::factory()->create();
        $favoritingUser->favoriteBooks()->attach($book);

        $this->deleteJson(route('api.v1.books.destroy', $book))->assertStatus(204);

        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id, 'genre_id' => $genre->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('favorites', ['book_id' => $book->id, 'user_id' => $favoritingUser->id]);
    }

    public function test_returns_404_for_nonexistent_book(): void
    {
        $response = $this->deleteJson('/api/v1/books/99999');

        $response->assertStatus(404);
        $response->assertExactJson(['error' => '書籍が見つかりませんでした。']);
    }
}
