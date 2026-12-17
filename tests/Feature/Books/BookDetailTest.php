<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_detail_page_shows_full_information(): void
    {
        $book = Book::factory()->create([
            'title' => '銀河鉄道の夜',
            'author' => '宮沢賢治',
            'isbn' => '1234567890123',
            'published_date' => '1934-09-10',
            'description' => '銀河を旅する物語。',
        ]);
        $genre = Genre::factory()->create(['name' => '児童文学']);
        $book->genres()->attach($genre);

        $response = $this->get(route('books.show', $book));

        $response->assertStatus(200);
        $response->assertSee('銀河鉄道の夜');
        $response->assertSee('宮沢賢治');
        $response->assertSee('1234567890123');
        $response->assertSee('1934-09-10');
        $response->assertDontSee('1934-09-10 00:00:00');
        $response->assertSee('銀河を旅する物語。');
        $response->assertSee('児童文学');
    }

    public function test_book_detail_shows_no_reviews_message_when_empty(): void
    {
        $book = Book::factory()->create();

        $response = $this->get(route('books.show', $book));

        $response->assertSee('まだレビューはありません。');
    }

    public function test_book_owner_sees_edit_and_delete_buttons(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);

        $response = $this->actingAs($owner)->get(route('books.show', $book));

        $response->assertSee(route('books.edit', $book), false);
        $response->assertSee(route('books.destroy', $book), false);
    }

    public function test_non_owner_does_not_see_edit_and_delete_buttons(): void
    {
        $other = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($other)->get(route('books.show', $book));

        $response->assertDontSee(route('books.edit', $book), false);
        // books.destroy と books.show は同じURLのため、フォームの action 属性として
        // 完全一致するかたちで確認する（books/{id}/favorites 等の前方一致を誤検出しないように）。
        $response->assertDontSee('action="'.route('books.destroy', $book).'"', false);
    }

    public function test_owner_can_view_the_book_edit_page(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);

        $response = $this->actingAs($owner)->get(route('books.edit', $book));

        $response->assertStatus(200);
    }

    public function test_non_owner_cannot_view_the_book_edit_page(): void
    {
        $other = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($other)->get(route('books.edit', $book));

        $response->assertStatus(403);
    }

    public function test_guest_is_redirected_to_login_from_the_book_edit_page(): void
    {
        $book = Book::factory()->create();

        $response = $this->get(route('books.edit', $book));

        $response->assertRedirect('/login');
    }

    public function test_owner_can_delete_their_book(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $owner->id]);
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);
        $review = Review::factory()->create(['book_id' => $book->id]);
        $owner->favoriteBooks()->attach($book->id);

        $response = $this->actingAs($owner)->delete(route('books.destroy', $book));

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success', '書籍を削除しました。');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('favorites', ['book_id' => $book->id]);
    }

    public function test_non_owner_cannot_delete_a_book(): void
    {
        $other = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($other)->delete(route('books.destroy', $book));

        $response->assertStatus(403);
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_guest_is_redirected_to_login_when_deleting_a_book(): void
    {
        $book = Book::factory()->create();

        $response = $this->delete(route('books.destroy', $book));

        $response->assertRedirect('/login');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_authenticated_user_can_toggle_favorite(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->post(route('favorites.toggle', $book));
        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);

        $this->actingAs($user)->post(route('favorites.toggle', $book));
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);
    }

    public function test_guest_is_redirected_to_login_when_toggling_favorite(): void
    {
        $book = Book::factory()->create();

        $response = $this->post(route('favorites.toggle', $book));

        $response->assertRedirect('/login');
    }

    public function test_book_belongs_to_many_favoriting_users(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $user->favoriteBooks()->attach($book->id);

        $this->assertTrue($book->favoritedByUsers->contains($user));
    }
}
