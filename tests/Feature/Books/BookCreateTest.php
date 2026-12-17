<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_a_book(): void
    {
        $user = User::factory()->create();
        $genre1 = Genre::factory()->create();
        $genre2 = Genre::factory()->create();

        $response = $this->actingAs($user)->post(route('books.store'), [
            'title' => '銀河鉄道の夜',
            'author' => '宮沢賢治',
            'isbn' => '1234567890123',
            'published_date' => '1934-09-10',
            'description' => '銀河を旅する物語。',
            'image_url' => 'https://example.com/image.jpg',
            'genres' => [$genre1->id, $genre2->id],
        ]);

        $book = Book::where('isbn', '1234567890123')->firstOrFail();

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', '書籍を登録しました。');
        $this->assertDatabaseHas('books', [
            'title' => '銀河鉄道の夜',
            'author' => '宮沢賢治',
            'isbn' => '1234567890123',
            'created_by' => $user->id,
        ]);
        $this->assertTrue($book->genres->pluck('id')->contains($genre1->id));
        $this->assertTrue($book->genres->pluck('id')->contains($genre2->id));
    }

    public function test_created_book_belongs_to_the_logged_in_user(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $this->actingAs($user)->post(route('books.store'), [
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '1111111111111',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $book = Book::where('isbn', '1111111111111')->firstOrFail();

        $this->assertSame($user->id, $book->created_by);
    }

    public function test_guest_is_redirected_to_login_when_creating_a_book(): void
    {
        $genre = Genre::factory()->create();

        $response = $this->post(route('books.store'), [
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '2222222222222',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseMissing('books', ['isbn' => '2222222222222']);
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

        $response = $this->actingAs($user)
            ->from(route('books.create'))
            ->post(route('books.store'), [
                'title' => 'タイトル',
                'author' => '著者',
                'isbn' => '3333333333333',
                'published_date' => '2020-01-01',
                'genres' => [],
            ]);

        $response->assertSessionHasErrors('genres');
        $this->assertSame(
            'ジャンルを1つ以上選択してください。',
            session('errors')->first('genres')
        );
    }

    public function test_genre_must_exist(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('books.create'))
            ->post(route('books.store'), [
                'title' => 'タイトル',
                'author' => '著者',
                'isbn' => '4444444444444',
                'published_date' => '2020-01-01',
                'genres' => [99999],
            ]);

        $response->assertSessionHasErrors('genres.0');
        $this->assertSame(
            '選択されたジャンルが存在しません。',
            session('errors')->first('genres.0')
        );
    }

    public function test_validation_errors_keep_the_previous_input(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('books.create'))
            ->post(route('books.store'), [
                'title' => '入力保持確認用タイトル',
                'author' => '著者',
                'isbn' => '',
                'published_date' => '2020-01-01',
                'genres' => [],
            ]);

        $response->assertRedirect(route('books.create'));
        $response->assertSessionHas('_old_input', function ($old) {
            return $old['title'] === '入力保持確認用タイトル';
        });
    }

    /**
     * @param  mixed  $value
     */
    private function assertValidationError(string $field, $value, string $message): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $payload = [
            'title' => 'タイトル',
            'author' => '著者',
            'isbn' => '5555555555555',
            'published_date' => '2020-01-01',
            'genres' => [$genre->id],
        ];
        $payload[$field] = $value;

        $response = $this->actingAs($user)
            ->from(route('books.create'))
            ->post(route('books.store'), $payload);

        $response->assertRedirect(route('books.create'));
        $response->assertSessionHasErrors($field);
        $this->assertSame($message, session('errors')->first($field));
    }
}
