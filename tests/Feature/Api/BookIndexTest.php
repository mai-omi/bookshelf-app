<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_books_with_genres_average_rating_and_review_count(): void
    {
        $genre = Genre::factory()->create(['name' => 'SF']);
        $book = Book::factory()->create(['title' => '銀河鉄道の夜']);
        $book->genres()->attach($genre);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 4]);
        Review::factory()->create(['book_id' => $book->id, 'rating' => 2]);

        $response = $this->getJson(route('api.v1.books.index'));

        $response->assertOk();
        $data = collect($response->json('data'))->firstWhere('id', $book->id);
        $this->assertSame('銀河鉄道の夜', $data['title']);
        $this->assertSame([['id' => $genre->id, 'name' => 'SF']], $data['genres']);
        $this->assertSame(3, $data['average_rating']);
        $this->assertSame(2, $data['review_count']);
    }

    public function test_book_without_reviews_has_null_average_rating_and_zero_review_count(): void
    {
        $book = Book::factory()->create();

        $response = $this->getJson(route('api.v1.books.index'));

        $data = collect($response->json('data'))->firstWhere('id', $book->id);
        $this->assertNull($data['average_rating']);
        $this->assertSame(0, $data['review_count']);
    }

    public function test_filters_by_keyword_matching_title_or_author(): void
    {
        $matchByTitle = Book::factory()->create(['title' => '吾輩は猫である', 'author' => '夏目漱石']);
        $matchByAuthor = Book::factory()->create(['title' => 'こころ', 'author' => '夏目漱石']);
        $noMatch = Book::factory()->create(['title' => '坊っちゃん', 'author' => '森鴎外']);

        $response = $this->getJson(route('api.v1.books.index', ['keyword' => '夏目']));

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($matchByTitle->id));
        $this->assertTrue($ids->contains($matchByAuthor->id));
        $this->assertFalse($ids->contains($noMatch->id));
    }

    public function test_filters_by_genre_id(): void
    {
        $sf = Genre::factory()->create();
        $romance = Genre::factory()->create();
        $sfBook = Book::factory()->create();
        $sfBook->genres()->attach($sf);
        $romanceBook = Book::factory()->create();
        $romanceBook->genres()->attach($romance);

        $response = $this->getJson(route('api.v1.books.index', ['genre_id' => $sf->id]));

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($sfBook->id));
        $this->assertFalse($ids->contains($romanceBook->id));
    }

    public function test_pagination_respects_per_page(): void
    {
        Book::factory()->count(15)->create();

        $response = $this->getJson(route('api.v1.books.index', ['per_page' => 5]));

        $response->assertOk();
        $this->assertCount(5, $response->json('data'));
        $this->assertSame(15, $response->json('meta.total'));
        $this->assertSame(3, $response->json('meta.last_page'));
    }

    public function test_default_per_page_is_twenty(): void
    {
        Book::factory()->count(25)->create();

        $response = $this->getJson(route('api.v1.books.index'));

        $response->assertOk();
        $this->assertCount(20, $response->json('data'));
        $this->assertSame(20, $response->json('meta.per_page'));
    }

    public function test_per_page_over_the_maximum_is_rejected(): void
    {
        $response = $this->getJson(route('api.v1.books.index', ['per_page' => 101]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('per_page');
    }

    public function test_genre_id_must_exist(): void
    {
        $response = $this->getJson(route('api.v1.books.index', ['genre_id' => 99999]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('genre_id');
    }
}
