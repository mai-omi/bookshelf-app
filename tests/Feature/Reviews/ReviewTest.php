<?php

namespace Tests\Feature\Reviews;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_post_a_review(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(route('reviews.store', $book), [
            'rating' => 4,
            'comment' => 'とても面白かったです。',
        ]);

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', 'レビューを投稿しました。');
        $this->assertDatabaseHas('reviews', [
            'book_id' => $book->id,
            'user_id' => $user->id,
            'rating' => 4,
            'comment' => 'とても面白かったです。',
        ]);
    }

    public function test_rating_is_required(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('reviews.store', $book), [
                'rating' => '',
                'comment' => 'コメント',
            ]);

        $response->assertSessionHasErrors('rating');
        $this->assertSame(
            '評価は1〜5の範囲で選択してください。',
            session('errors')->first('rating')
        );
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('reviews.store', $book), [
                'rating' => 6,
                'comment' => 'コメント',
            ]);

        $response->assertSessionHasErrors('rating');
        $this->assertSame(
            '評価は1〜5の範囲で選択してください。',
            session('errors')->first('rating')
        );
    }

    public function test_comment_is_required(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('reviews.store', $book), [
                'rating' => 3,
                'comment' => '',
            ]);

        $response->assertSessionHasErrors('comment');
        $this->assertSame(
            'コメントは必須です。',
            session('errors')->first('comment')
        );
    }

    public function test_guest_is_redirected_to_login_when_posting_a_review(): void
    {
        $book = Book::factory()->create();

        $response = $this->post(route('reviews.store', $book), [
            'rating' => 5,
            'comment' => 'コメント',
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_authenticated_user_can_toggle_like_on_a_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create();

        $this->actingAs($user)->post(route('reviews.like', $review));
        $this->assertDatabaseHas('review_likes', ['user_id' => $user->id, 'review_id' => $review->id]);

        $this->actingAs($user)->post(route('reviews.like', $review));
        $this->assertDatabaseMissing('review_likes', ['user_id' => $user->id, 'review_id' => $review->id]);

        $this->actingAs($user)->post(route('reviews.like', $review));
        $this->assertDatabaseHas('review_likes', ['user_id' => $user->id, 'review_id' => $review->id]);
    }

    public function test_guest_is_redirected_to_login_when_liking_a_review(): void
    {
        $review = Review::factory()->create();

        $response = $this->post(route('reviews.like', $review));

        $response->assertRedirect('/login');
    }

    public function test_review_author_sees_edit_and_delete_links_on_the_book_detail_page(): void
    {
        $author = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id, 'user_id' => $author->id]);

        $response = $this->actingAs($author)->get(route('books.show', $book));

        $response->assertSee(route('reviews.edit', $review), false);
        $response->assertSee(route('reviews.destroy', $review), false);
    }

    public function test_non_author_does_not_see_edit_and_delete_links_for_others_review(): void
    {
        $other = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id]);

        $response = $this->actingAs($other)->get(route('books.show', $book));

        $response->assertDontSee(route('reviews.edit', $review), false);
        // reviews.destroy と reviews.like は同じ /reviews/{id} から始まるURLのため、
        // フォームの action 属性として完全一致するかたちで確認する。
        $response->assertDontSee('action="'.route('reviews.destroy', $review).'"', false);
    }

    public function test_review_owner_can_view_the_edit_page(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('reviews.edit', $review));

        $response->assertStatus(200);
    }

    public function test_non_owner_cannot_view_the_review_edit_page(): void
    {
        $other = User::factory()->create();
        $review = Review::factory()->create();

        $response = $this->actingAs($other)->get(route('reviews.edit', $review));

        $response->assertStatus(403);
    }

    public function test_guest_is_redirected_to_login_from_the_review_edit_page(): void
    {
        $review = Review::factory()->create();

        $response = $this->get(route('reviews.edit', $review));

        $response->assertRedirect('/login');
    }

    public function test_review_owner_can_delete_their_review(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id, 'user_id' => $user->id]);
        $liker = User::factory()->create();
        $liker->likedReviews()->attach($review->id);

        $response = $this->actingAs($user)->delete(route('reviews.destroy', $review));

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', 'レビューを削除しました。');
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('review_likes', ['review_id' => $review->id]);
    }

    public function test_non_owner_cannot_delete_a_review(): void
    {
        $other = User::factory()->create();
        $review = Review::factory()->create();

        $response = $this->actingAs($other)->delete(route('reviews.destroy', $review));

        $response->assertStatus(403);
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }

    public function test_guest_is_redirected_to_login_when_deleting_a_review(): void
    {
        $review = Review::factory()->create();

        $response = $this->delete(route('reviews.destroy', $review));

        $response->assertRedirect('/login');
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }

    public function test_review_belongs_to_book_and_user(): void
    {
        $book = Book::factory()->create();
        $user = User::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id, 'user_id' => $user->id]);

        $this->assertTrue($review->book->is($book));
        $this->assertTrue($review->user->is($user));
    }

    public function test_review_belongs_to_many_liking_users(): void
    {
        $review = Review::factory()->create();
        $user = User::factory()->create();
        $user->likedReviews()->attach($review->id);

        $this->assertTrue($review->likedByUsers->contains($user));
        $this->assertTrue($user->likedReviews->contains($review));
    }
}
