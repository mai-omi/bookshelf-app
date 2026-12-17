<?php

namespace Tests\Feature\Reviews;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_update_their_review(): void
    {
        $author = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create([
            'book_id' => $book->id,
            'user_id' => $author->id,
            'rating' => 2,
            'comment' => '元のコメント',
        ]);

        $response = $this->actingAs($author)->put(route('reviews.update', $review), [
            'rating' => 5,
            'comment' => '更新後のコメント',
        ]);

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', 'レビューを更新しました。');
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => '更新後のコメント',
        ]);
    }

    public function test_book_id_and_user_id_are_not_changed_by_update(): void
    {
        $author = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id, 'user_id' => $author->id]);

        $this->actingAs($author)->put(route('reviews.update', $review), [
            'rating' => 3,
            'comment' => 'コメント',
        ]);

        $review->refresh();
        $this->assertSame($book->id, $review->book_id);
        $this->assertSame($author->id, $review->user_id);
    }

    public function test_non_author_cannot_update_a_review(): void
    {
        $other = User::factory()->create();
        $review = Review::factory()->create(['comment' => '元のコメント']);

        $response = $this->actingAs($other)->put(route('reviews.update', $review), [
            'rating' => 5,
            'comment' => '書き換えコメント',
        ]);

        $response->assertStatus(403);
        $this->assertSame('元のコメント', $review->fresh()->comment);
    }

    public function test_guest_is_redirected_to_login_when_updating_a_review(): void
    {
        $review = Review::factory()->create(['comment' => '元のコメント']);

        $response = $this->put(route('reviews.update', $review), [
            'rating' => 5,
            'comment' => '書き換えコメント',
        ]);

        $response->assertRedirect('/login');
        $this->assertSame('元のコメント', $review->fresh()->comment);
    }

    public function test_rating_is_required(): void
    {
        $this->assertValidationError('rating', '', '評価は1〜5の範囲で選択してください。');
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $this->assertValidationError('rating', 6, '評価は1〜5の範囲で選択してください。');
    }

    public function test_comment_is_required(): void
    {
        $this->assertValidationError('comment', '', 'コメントは必須です。');
    }

    public function test_comment_must_not_exceed_max_length(): void
    {
        $author = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $author->id]);

        $response = $this->actingAs($author)
            ->from(route('reviews.edit', $review))
            ->put(route('reviews.update', $review), [
                'rating' => 3,
                'comment' => str_repeat('あ', 1001),
            ]);

        $response->assertSessionHasErrors('comment');
    }

    public function test_validation_errors_keep_the_previous_input(): void
    {
        $author = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $author->id]);

        $response = $this->actingAs($author)
            ->from(route('reviews.edit', $review))
            ->put(route('reviews.update', $review), [
                'rating' => '',
                'comment' => '入力保持確認用コメント',
            ]);

        $response->assertRedirect(route('reviews.edit', $review));
        $response->assertSessionHas('_old_input', function ($old) {
            return $old['comment'] === '入力保持確認用コメント';
        });
    }

    /**
     * @param  mixed  $value
     */
    private function assertValidationError(string $field, $value, string $message): void
    {
        $author = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $author->id]);

        $payload = [
            'rating' => 3,
            'comment' => 'コメント',
        ];
        $payload[$field] = $value;

        $response = $this->actingAs($author)
            ->from(route('reviews.edit', $review))
            ->put(route('reviews.update', $review), $payload);

        $response->assertRedirect(route('reviews.edit', $review));
        $response->assertSessionHasErrors($field);
        $this->assertSame($message, session('errors')->first($field));
    }
}
