<?php

namespace Tests\Feature\Genres;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_genre_edit_page_shows_the_current_name_as_the_initial_value(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '小説']);

        $response = $this->actingAs($user)->get(route('genres.edit', $genre));

        $response->assertStatus(200);
        $response->assertSee('value="小説"', false);
    }

    public function test_authenticated_user_can_update_a_genre(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '小説']);

        $response = $this->actingAs($user)->put(route('genres.update', $genre), [
            'name' => 'SF',
        ]);

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを更新しました。');
        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => 'SF']);
    }

    public function test_updating_with_the_same_name_succeeds(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '小説']);

        $response = $this->actingAs($user)->put(route('genres.update', $genre), [
            'name' => '小説',
        ]);

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('success', 'ジャンルを更新しました。');
        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '小説']);
    }

    public function test_genre_name_is_required_on_update(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '小説']);

        $response = $this->actingAs($user)->put(route('genres.update', $genre), [
            'name' => '',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '小説']);
    }

    public function test_updating_to_another_genres_name_is_rejected(): void
    {
        $user = User::factory()->create();
        Genre::factory()->create(['name' => 'ビジネス']);
        $genre = Genre::factory()->create(['name' => '小説']);

        $response = $this->actingAs($user)->put(route('genres.update', $genre), [
            'name' => 'ビジネス',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '小説']);
    }

    public function test_guest_is_redirected_to_login_from_the_genre_edit_page(): void
    {
        $genre = Genre::factory()->create();

        $response = $this->get(route('genres.edit', $genre));

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_update_a_genre(): void
    {
        $genre = Genre::factory()->create(['name' => '小説']);

        $response = $this->put(route('genres.update', $genre), [
            'name' => 'SF',
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '小説']);
    }

    public function test_genre_edit_page_returns_404_for_a_nonexistent_genre(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $nonexistentId = $genre->id + 1;

        $response = $this->actingAs($user)->get("/genres/{$nonexistentId}/edit");

        $response->assertStatus(404);
    }

    public function test_genre_update_returns_404_for_a_nonexistent_genre(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $nonexistentId = $genre->id + 1;

        $response = $this->actingAs($user)->put("/genres/{$nonexistentId}", [
            'name' => 'SF',
        ]);

        $response->assertStatus(404);
    }
}
