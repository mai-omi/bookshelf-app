<?php

namespace Tests\Feature\Genres;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_genre_detail_page_shows_genre_name_and_linked_books(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '小説']);
        $book = Book::factory()->create(['title' => '銀河鉄道の夜']);
        $genre->books()->attach($book);

        $response = $this->actingAs($user)->get(route('genres.show', $genre));

        $response->assertStatus(200);
        $response->assertSee('小説');
        $response->assertSee('銀河鉄道の夜');
    }

    public function test_genre_detail_page_paginates_linked_books_by_ten(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $books = Book::factory()->count(11)->create();
        $genre->books()->attach($books);

        $response = $this->actingAs($user)->get(route('genres.show', $genre));

        $response->assertStatus(200);
        $response->assertViewHas('books', function ($paginatedBooks) {
            return $paginatedBooks->count() === 10 && $paginatedBooks->lastPage() === 2;
        });
        foreach ($books->sortBy('id')->take(10) as $book) {
            $response->assertSee($book->title);
        }
        $response->assertDontSee($books->sortBy('id')->last()->title);
        $response->assertSee(route('genres.show', $genre).'?page=2', false);
    }

    public function test_genre_detail_page_shows_no_books_message_when_empty(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)->get(route('genres.show', $genre));

        $response->assertStatus(200);
        $response->assertSee('このジャンルの書籍はまだ登録されていません。');
    }

    public function test_guest_is_redirected_to_login_from_the_genre_detail_page(): void
    {
        $genre = Genre::factory()->create();

        $response = $this->get(route('genres.show', $genre));

        $response->assertRedirect('/login');
    }

    public function test_genre_detail_page_returns_404_for_a_nonexistent_genre(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $nonexistentId = $genre->id + 1;

        $response = $this->actingAs($user)->get("/genres/{$nonexistentId}");

        $response->assertStatus(404);
    }
}
