<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_create_a_book_without_authentication(): void
    {
        $user = User::factory()->create();
        $genre1 = Genre::factory()->create();
        $genre2 = Genre::factory()->create();

        $response = $this->postJson(route('api.v1.books.store'), [
            'user_id' => $user->id,
            'title' => '銀河鉄道の夜',
            'author' => '宮沢賢治',
            'isbn' => '1234567890123',
            'published_date' => '1934-09-10',
            'description' => '銀河を旅する物語。',
            'image_url' => 'https://example.com/image.jpg',
            'genres' => [$genre1->id, $genre2->id],
        ]);

        $response->assertStatus(201);
        $book = Book::where('isbn', '1234567890123')->firstOrFail();
        $response->assertJsonPath('data.id', $book->id);
        $response->assertJsonPath('data.title', '銀河鉄道の夜');
        $this->assertDatabaseHas('books', [
            'title' => '銀河鉄道の夜',
            'isbn' => '1234567890123',
            'created_by' => $user->id,
        ]);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => $genre1->id]);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => $genre2->id]);
    }

    public function test_isbn_conflict_that_only_arises_during_the_store_transaction_returns_a_validation_error(): void
    {
        // バリデーション通過後、実際の登録クエリが走る直前（creatingイベント）に別のリクエストが
        // 同じISBNの書籍を登録したという状況をシミュレートし、DBのUNIQUE制約違反が
        // フレンドリーな422バリデーションエラーに変換されることを検証する。
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        Book::creating(function () {
            Book::withoutEvents(function () {
                Book::factory()->create(['isbn' => '6666666666666']);
            });
        });

        $response = $this->postJson(route('api.v1.books.store'), [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '6666666666666',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(422);
        $this->assertSame(
            ['このISBNは既に登録されています。'],
            $response->json('errors.isbn')
        );
    }

    public function test_user_id_is_required(): void
    {
        $this->assertValidationError('user_id', '', 'ユーザーIDは必須です。');
    }

    public function test_user_id_must_exist(): void
    {
        $this->assertValidationError('user_id', 99999, '指定されたユーザーが存在しません。');
    }

    public function test_title_is_required(): void
    {
        $this->assertValidationError('title', '', 'タイトルは必須です。');
    }

    public function test_author_is_required(): void
    {
        $this->assertValidationError('author', '', '著者は必須です。');
    }

    public function test_isbn_is_required(): void
    {
        $this->assertValidationError('isbn', '', 'ISBNは必須です。');
    }

    public function test_isbn_must_be_thirteen_characters(): void
    {
        $this->assertValidationError('isbn', '123', 'ISBNは13桁で入力してください。');
    }

    public function test_isbn_must_be_unique(): void
    {
        Book::factory()->create(['isbn' => '9999999999999']);

        $this->assertValidationError('isbn', '9999999999999', 'このISBNは既に登録されています。');
    }

    public function test_published_date_is_required(): void
    {
        $this->assertValidationError('published_date', '', '出版日は必須です。');
    }

    public function test_published_date_must_be_a_valid_date(): void
    {
        $this->assertValidationError('published_date', 'not-a-date', '出版日は有効な日付で入力してください。');
    }

    public function test_genres_are_required(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson(route('api.v1.books.store'), [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '3333333333333',
            'published_date' => '2020-01-01',
            'genres' => [],
        ]);

        $response->assertStatus(422);
        $this->assertSame(['ジャンルを1つ以上選択してください。'], $response->json('errors.genres'));
    }

    public function test_genre_must_exist(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson(route('api.v1.books.store'), [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '4444444444444',
            'published_date' => '2020-01-01',
            'genres' => [99999],
        ]);

        $response->assertStatus(422);
        $this->assertSame(
            ['選択されたジャンルが存在しません。'],
            $response->json('errors')['genres.0']
        );
    }

    /**
     * @param  mixed  $value
     */
    private function assertValidationError(string $field, $value, string $message): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $payload = [
            'user_id' => $user->id,
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '5555555555555',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ];
        $payload[$field] = $value;

        $response = $this->postJson(route('api.v1.books.store'), $payload);

        $response->assertStatus(422);
        $response->assertJsonPath("errors.{$field}.0", $message);
    }
}
