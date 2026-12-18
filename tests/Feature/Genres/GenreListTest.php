<?php

namespace Tests\Feature\Genres;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GenreListTest extends TestCase
{
    use RefreshDatabase;

    public function test_genre_list_shows_registered_genre_names(): void
    {
        $user = User::factory()->create();
        Genre::factory()->create(['name' => '小説']);
        Genre::factory()->create(['name' => 'ビジネス']);

        $response = $this->actingAs($user)->get(route('genres.index'));

        $response->assertStatus(200);
        $response->assertSee('小説');
        $response->assertSee('ビジネス');
    }

    public function test_genre_list_shows_the_number_of_linked_books(): void
    {
        $user = User::factory()->create();
        $genreWithBooks = Genre::factory()->create(['name' => '紐付きあり']);
        $genreWithoutBooks = Genre::factory()->create(['name' => '紐付きなし']);
        $books = Book::factory()->count(2)->create();
        $genreWithBooks->books()->attach($books);

        $response = $this->actingAs($user)->get(route('genres.index'));

        $response->assertStatus(200);
        $response->assertSeeInOrder(['紐付きあり', '2冊']);
        $response->assertSeeInOrder(['紐付きなし', '0冊']);
    }

    public function test_empty_genre_list_shows_a_message(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('genres.index'));

        $response->assertStatus(200);
        $response->assertSee('ジャンルが登録されていません。');
    }

    public function test_guest_is_redirected_to_login_from_the_genre_list(): void
    {
        $response = $this->get(route('genres.index'));

        $response->assertRedirect('/login');
    }

    public function test_genre_name_in_the_list_links_to_the_genre_detail_page(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)->get(route('genres.index'));

        $response->assertSee(route('genres.show', $genre), false);

        $detailResponse = $this->actingAs($user)->get(route('genres.show', $genre));
        $detailResponse->assertStatus(200);
    }

    public function test_genre_detail_page_does_not_n_plus_one_query_each_books_genres(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $books = Book::factory()->count(10)->create();
        $genre->books()->attach($books);
        foreach ($books as $book) {
            $book->genres()->attach(Genre::factory()->create());
        }

        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $this->actingAs($user)->get(route('genres.show', $genre))->assertStatus(200);

        $this->assertLessThan(10, $queryCount, 'Expected the genre detail page to eager-load each book\'s genres instead of querying per book.');
    }

    public function test_authenticated_user_can_view_the_genre_create_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('genres.create'));

        $response->assertStatus(200);
    }

    public function test_guest_is_redirected_to_login_from_the_genre_create_page(): void
    {
        $response = $this->get(route('genres.create'));

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_the_genre_edit_page(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)->get(route('genres.edit', $genre));

        $response->assertStatus(200);
    }

    public function test_guest_is_redirected_to_login_from_the_genre_edit_page(): void
    {
        $genre = Genre::factory()->create();

        $response = $this->get(route('genres.edit', $genre));

        $response->assertRedirect('/login');
    }

    public function test_genre_without_linked_books_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)->delete(route('genres.destroy', $genre));

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを削除しました。');
        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
    }

    public function test_genre_with_linked_books_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        $genre->books()->attach($book);

        $response = $this->actingAs($user)->delete(route('genres.destroy', $genre));

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('error', 'このジャンルには書籍が紐付いているため削除できません。');
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
        $this->assertDatabaseHas('book_genre', ['genre_id' => $genre->id, 'book_id' => $book->id]);
    }

    public function test_guest_cannot_delete_a_genre(): void
    {
        $genre = Genre::factory()->create();

        $response = $this->delete(route('genres.destroy', $genre));

        $response->assertRedirect('/login');
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
    }
}
