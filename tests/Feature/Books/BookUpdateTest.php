<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_their_book(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id, 'title' => '元のタイトル']);
        $oldGenre = Genre::factory()->create();
        $newGenre = Genre::factory()->create();
        $book->genres()->attach($oldGenre);

        $response = $this->actingAs($owner)->put(route('books.update', $book), [
            'title' => '更新後のタイトル',
            'author' => '更新後の著者',
            'isbn' => '1234567890123',
            'published_date' => '2021-05-05',
            'description' => '更新後の説明。',
            'image_url' => 'https://example.com/updated.jpg',
            'genres' => [$newGenre->id],
        ]);

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', '書籍情報を更新しました。');
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後のタイトル',
            'author' => '更新後の著者',
            'isbn' => '1234567890123',
        ]);
        $book->refresh();
        $this->assertTrue($book->genres->pluck('id')->contains($newGenre->id));
        $this->assertFalse($book->genres->pluck('id')->contains($oldGenre->id));
    }

    public function test_created_by_is_not_changed_by_update(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);
        $genre = Genre::factory()->create();

        $this->actingAs($owner)->put(route('books.update', $book), [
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
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id, 'isbn' => '1111111111111']);
        $genre = Genre::factory()->create();

        $response = $this->actingAs($owner)->put(route('books.update', $book), [
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '1111111111111',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(route('books.show', $book));
    }

    public function test_isbn_cannot_be_changed_to_another_books_isbn(): void
    {
        $owner = User::factory()->create();
        Book::factory()->create(['isbn' => '2222222222222']);
        $book = Book::factory()->create(['created_by' => $owner->id, 'isbn' => '3333333333333']);
        $genre = Genre::factory()->create();

        $response = $this->actingAs($owner)
            ->from(route('books.edit', $book))
            ->put(route('books.update', $book), [
                'title' => 'タイトル',
                'author' => '著者',
                'isbn' => '2222222222222',
                'published_date' => '2020-01-01',
                'genres' => [$genre->id],
            ]);

        $response->assertSessionHasErrors('isbn');
        $this->assertSame(
            'このISBNは既に登録されています。',
            session('errors')->first('isbn')
        );
    }

    public function test_non_owner_cannot_update_a_book(): void
    {
        $other = User::factory()->create();
        $book = Book::factory()->create(['title' => '元のタイトル']);
        $genre = Genre::factory()->create();

        $response = $this->actingAs($other)->put(route('books.update', $book), [
            'title' => '書き換えタイトル',
            'author' => '著者',
            'isbn' => $book->isbn,
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(403);
        $this->assertSame('元のタイトル', $book->fresh()->title);
    }

    public function test_guest_is_redirected_to_login_when_updating_a_book(): void
    {
        $book = Book::factory()->create(['title' => '元のタイトル']);
        $genre = Genre::factory()->create();

        $response = $this->put(route('books.update', $book), [
            'title' => '書き換えタイトル',
            'author' => '著者',
            'isbn' => $book->isbn,
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertRedirect('/login');
        $this->assertSame('元のタイトル', $book->fresh()->title);
    }

    public function test_title_is_required(): void
    {
        $this->assertValidationError('title', '', 'タイトルは必須です。');
    }

    public function test_isbn_is_required(): void
    {
        $this->assertValidationError('isbn', '', 'ISBNは必須です。');
    }

    public function test_isbn_must_be_thirteen_characters(): void
    {
        $this->assertValidationError('isbn', '123', 'ISBNは13桁で入力してください。');
    }

    public function test_author_is_required(): void
    {
        $this->assertValidationError('author', '', '著者は必須です。');
    }

    public function test_published_date_is_required(): void
    {
        $this->assertValidationError('published_date', '', '出版日は必須です。');
    }

    public function test_image_url_must_be_a_valid_url(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);
        $genre = Genre::factory()->create();

        $response = $this->actingAs($owner)
            ->from(route('books.edit', $book))
            ->put(route('books.update', $book), [
                'title' => 'タイトル',
                'author' => '著者',
                'isbn' => $book->isbn,
                'published_date' => '2020-01-01',
                'image_url' => 'not-a-url',
                'genres' => [$genre->id],
            ]);

        $response->assertSessionHasErrors('image_url');
    }

    public function test_genre_must_exist(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);

        $response = $this->actingAs($owner)
            ->from(route('books.edit', $book))
            ->put(route('books.update', $book), [
                'title' => 'タイトル',
                'author' => '著者',
                'isbn' => $book->isbn,
                'published_date' => '2020-01-01',
                'genres' => [99999],
            ]);

        $response->assertSessionHasErrors('genres.0');
        $this->assertSame(
            '選択されたジャンルが存在しません。',
            session('errors')->first('genres.0')
        );
    }

    public function test_genres_are_required(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);

        $response = $this->actingAs($owner)
            ->from(route('books.edit', $book))
            ->put(route('books.update', $book), [
                'title' => 'タイトル',
                'author' => '著者',
                'isbn' => $book->isbn,
                'published_date' => '2020-01-01',
                'genres' => [],
            ]);

        $response->assertSessionHasErrors('genres');
        $this->assertSame(
            'ジャンルを1つ以上選択してください。',
            session('errors')->first('genres')
        );
    }

    public function test_validation_errors_keep_the_previous_input(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);

        $response = $this->actingAs($owner)
            ->from(route('books.edit', $book))
            ->put(route('books.update', $book), [
                'title' => '入力保持確認用タイトル',
                'author' => '著者',
                'isbn' => '',
                'published_date' => '2020-01-01',
                'genres' => [],
            ]);

        $response->assertRedirect(route('books.edit', $book));
        $response->assertSessionHas('_old_input', function ($old) {
            return $old['title'] === '入力保持確認用タイトル';
        });
    }

    /**
     * @param  mixed  $value
     */
    private function assertValidationError(string $field, $value, string $message): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);
        $genre = Genre::factory()->create();

        $payload = [
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '5555555555556',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ];
        $payload[$field] = $value;

        $response = $this->actingAs($owner)
            ->from(route('books.edit', $book))
            ->put(route('books.update', $book), $payload);

        $response->assertRedirect(route('books.edit', $book));
        $response->assertSessionHasErrors($field);
        $this->assertSame($message, session('errors')->first($field));
    }
}
