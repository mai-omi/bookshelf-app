<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForceJsonResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_error_is_json_even_without_an_accept_header_on_store(): void
    {
        $response = $this->post('/api/v1/books', []);

        $response->assertStatus(422);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonValidationErrors(['title', 'author', 'isbn', 'published_date', 'genres']);
    }

    public function test_validation_error_is_json_even_without_an_accept_header_on_update(): void
    {
        $book = Book::factory()->create();

        $response = $this->put("/api/v1/books/{$book->id}", []);

        $response->assertStatus(422);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonValidationErrors(['user_id', 'title']);
    }

    public function test_validation_error_is_json_even_without_an_accept_header_on_index(): void
    {
        $response = $this->get('/api/v1/books?per_page=101');

        $response->assertStatus(422);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonValidationErrors(['per_page']);
    }

    public function test_not_found_is_still_json_without_an_accept_header(): void
    {
        $response = $this->get('/api/v1/books/99999');

        $response->assertStatus(404);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertExactJson(['error' => '書籍が見つかりませんでした。']);
    }

    public function test_successful_requests_are_still_json_without_an_accept_header(): void
    {
        Book::factory()->create();

        $response = $this->get('/api/v1/books');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');
    }
}
