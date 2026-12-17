<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookListTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_list_displays_title_author_and_genres(): void
    {
        $book = Book::factory()->create([
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
        ]);
        $genre = Genre::factory()->create(['name' => '小説']);
        $book->genres()->attach($genre);

        $response = $this->get('/books');

        $response->assertStatus(200);
        $response->assertSee('吾輩は猫である');
        $response->assertSee('夏目漱石');
        $response->assertSee('小説');
    }

    public function test_root_path_shows_the_same_book_list(): void
    {
        Book::factory()->create(['title' => 'ルートパスの確認用書籍']);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('ルートパスの確認用書籍');
    }

    public function test_book_list_is_paginated_to_ten_per_page(): void
    {
        Book::factory()->count(11)->create();

        $response = $this->get('/books');

        $response->assertStatus(200);
        $response->assertViewHas('books', function ($books) {
            return $books->count() === 10 && $books->total() === 11;
        });
    }

    public function test_empty_book_list_shows_a_message(): void
    {
        $response = $this->get('/books');

        $response->assertStatus(200);
        $response->assertSee('書籍が登録されていません。');
    }

    public function test_guest_can_view_the_book_list(): void
    {
        $response = $this->get('/books');

        $response->assertStatus(200);
    }

    public function test_book_title_links_to_the_book_detail_page(): void
    {
        $book = Book::factory()->create();

        $response = $this->get('/books');

        $response->assertSee(route('books.show', $book), false);
    }

    public function test_book_detail_page_is_reachable_as_a_guest(): void
    {
        $book = Book::factory()->create(['title' => '詳細画面確認用書籍']);

        $response = $this->get(route('books.show', $book));

        $response->assertStatus(200);
        $response->assertSee('詳細画面確認用書籍');
    }

    public function test_authenticated_user_can_view_the_book_create_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/books/create');

        $response->assertStatus(200);
    }

    public function test_guest_is_redirected_to_login_from_the_book_create_page(): void
    {
        $response = $this->get('/books/create');

        $response->assertRedirect('/login');
    }

    public function test_book_belongs_to_many_genres(): void
    {
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);

        $this->assertTrue($book->genres->contains($genre));
    }

    public function test_genre_belongs_to_many_books(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        $genre->books()->attach($book);

        $this->assertTrue($genre->books->contains($book));
    }

    public function test_user_has_many_created_books(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['created_by' => $user->id]);

        $this->assertTrue($user->books->contains($book));
    }
}
