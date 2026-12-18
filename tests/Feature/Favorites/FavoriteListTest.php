<?php

namespace Tests\Feature\Favorites;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteListTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorite_list_shows_the_users_favorited_books(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['title' => 'お気に入りの本', 'author' => 'お気に入り著者']);
        $user->favoriteBooks()->attach($book);

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertStatus(200);
        $response->assertSee('お気に入りの本');
        $response->assertSee('お気に入り著者');
        $response->assertSee($book->isbn);
    }

    public function test_favorite_list_only_shows_the_logged_in_users_favorites(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $myBook = Book::factory()->create(['title' => '自分のお気に入り']);
        $othersBook = Book::factory()->create(['title' => '他人のお気に入り']);
        $user->favoriteBooks()->attach($myBook);
        $other->favoriteBooks()->attach($othersBook);

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertSee('自分のお気に入り');
        $response->assertDontSee('他人のお気に入り');
    }

    public function test_favorite_list_is_paginated_to_ten_per_page(): void
    {
        $user = User::factory()->create();
        $books = Book::factory()->count(11)->create();
        $user->favoriteBooks()->attach($books);

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertStatus(200);
        $response->assertViewHas('books', function ($books) {
            return $books->count() === 10 && $books->total() === 11;
        });
    }

    public function test_empty_favorite_list_shows_a_message_and_a_link_to_books(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertStatus(200);
        $response->assertSee('お気に入りに登録された書籍はありません。');
        $response->assertSee(route('books.index'), false);
    }

    public function test_guest_is_redirected_to_login_from_the_favorite_list(): void
    {
        $response = $this->get(route('favorites.index'));

        $response->assertRedirect('/login');
    }

    public function test_book_title_in_favorite_list_links_to_the_book_detail_page(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $user->favoriteBooks()->attach($book);

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertSee(route('books.show', $book), false);
    }

    public function test_unfavoriting_from_the_list_removes_it_from_the_list(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['title' => '解除対象の本']);
        $user->favoriteBooks()->attach($book);

        $this->actingAs($user)->post(route('favorites.toggle', $book));

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertDontSee('解除対象の本');
    }
}
