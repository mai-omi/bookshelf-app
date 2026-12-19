<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_belongs_to_a_user(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($review->user->is($user));
    }

    public function test_review_belongs_to_a_book(): void
    {
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id]);

        $this->assertTrue($review->book->is($book));
    }

    public function test_review_belongs_to_many_liking_users(): void
    {
        $review = Review::factory()->create();
        $liker = User::factory()->create();

        $review->likedByUsers()->attach($liker->id);

        $this->assertTrue($review->likedByUsers->contains($liker));
    }

    public function test_liked_by_users_relation_has_timestamps(): void
    {
        $review = Review::factory()->create();
        $liker = User::factory()->create();

        $review->likedByUsers()->attach($liker->id);

        $pivot = $review->likedByUsers()->first()->pivot;
        $this->assertNotNull($pivot->created_at);
        $this->assertNotNull($pivot->updated_at);
    }
}
