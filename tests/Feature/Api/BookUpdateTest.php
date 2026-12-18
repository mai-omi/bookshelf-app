<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_update_a_book_and_genres_are_synced(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id, 'title' => '元のタイトル']);
        $oldGenre = Genre::factory()->create();
        $newGenre = Genre::factory()->create();
        $book->genres()->attach($oldGenre);
        $otherUser = User::factory()->create();

        $response = $this->putJson(route('api.v1.books.update', $book), [
            'user_id' => $otherUser->id,
            'title' => '更新後のタイトル',
            'author' => '更新後の著者',
            'isbn' => '1234567890123',
            'published_date' => '2021-05-05',
            'description' => '更新後の説明。',
            'image_url' => 'https://example.com/updated.jpg',
            'genres' => [$newGenre->id],
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.title', '更新後のタイトル');
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後のタイトル',
            'isbn' => '1234567890123',
        ]);
        $book->refresh();
        $this->assertTrue($book->genres->pluck('id')->contains($newGenre->id));
        $this->assertFalse($book->genres->pluck('id')->contains($oldGenre->id));
    }

    public function test_update_response_includes_existing_review_stats(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        Review::factory()->create(['book_id' => $book->id, 'rating' => 4]);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 2]);

        $response = $this->putJson(route('api.v1.books.update', $book), [
            'user_id' => $user->id,
            'title' => '更新後のタイトル',
            'author' => '著者',
            'isbn' => $book->isbn,
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.review_count', 2);
        $response->assertJsonPath('data.average_rating', 3);
    }

    public function test_isbn_conflict_that_only_arises_during_the_update_transaction_returns_a_validation_error(): void
    {
        // バリデーション通過後、実際の更新クエリが走る直前（updatingイベント）に別のリクエストが
        // 同じISBNの書籍を登録したという状況をシミュレートし、DBのUNIQUE制約違反が
        // フレンドリーな422バリデーションエラーに変換されることを検証する。
        $user = User::factory()->create();
        $book = Book::factory()->create(['isbn' => '8888888888888']);
        $genre = Genre::factory()->create();

        Book::updating(function () {
            Book::withoutEvents(function () {
                Book::factory()->create(['isbn' => '7777777777777']);
            });
        });

        $response = $this->putJson(route('api.v1.books.update', $book), [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '7777777777777',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(422);
        $this->assertSame(
            ['このISBNは既に登録されています。'],
            $response->json('errors.isbn')
        );
    }

    public function test_created_by_is_not_changed_by_update(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);
        $genre = Genre::factory()->create();

        $this->putJson(route('api.v1.books.update', $book), [
            'user_id' => $otherUser->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => $book->isbn,
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $this->assertSame($owner->id, $book->fresh()->created_by);
    }

    public function test_isbn_unique_check_ignores_the_book_itself(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['isbn' => '1111111111111']);
        $genre = Genre::factory()->create();

        $response = $this->putJson(route('api.v1.books.update', $book), [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '1111111111111',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertOk();
    }

    public function test_isbn_cannot_be_changed_to_another_books_isbn(): void
    {
        $user = User::factory()->create();
        Book::factory()->create(['isbn' => '2222222222222']);
        $book = Book::factory()->create(['isbn' => '3333333333333']);
        $genre = Genre::factory()->create();

        $response = $this->putJson(route('api.v1.books.update', $book), [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '2222222222222',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(422);
        $this->assertSame(
            ['このISBNは既に登録されています。'],
            $response->json('errors.isbn')
        );
    }

    public function test_returns_404_for_nonexistent_book(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->putJson('/api/v1/books/99999', [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '6666666666666',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(404);
        $response->assertExactJson(['error' => '書籍が見つかりませんでした。']);
    }

    public function test_title_is_required(): void
    {
        $this->assertValidationError('title', '', 'タイトルは必須です。');
    }

    public function test_genres_are_required(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->putJson(route('api.v1.books.update', $book), [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => $book->isbn,
            'published_date' => '2020-01-01',
            'genres' => [],
        ]);

        $response->assertStatus(422);
        $this->assertSame(['ジャンルを1つ以上選択してください。'], $response->json('errors.genres'));
    }

    /**
     * @param  mixed  $value
     */
    private function assertValidationError(string $field, $value, string $message): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();

        $payload = [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => $book->isbn,
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ];
        $payload[$field] = $value;

        $response = $this->putJson(route('api.v1.books.update', $book), $payload);

        $response->assertStatus(422);
        $response->assertJsonPath("errors.{$field}.0", $message);
    }
}
