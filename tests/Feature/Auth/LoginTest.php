<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    public function test_authenticated_users_are_redirected_away_from_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/');
    }

    public function test_login_form_links_to_the_registration_screen(): void
    {
        $response = $this->get('/login');

        $response->assertSee(route('register'), false);
    }

    public function test_users_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/');
    }

    public function test_login_redirects_to_the_intended_page_after_authenticating(): void
    {
        Route::middleware('auth')->get('/test-protected-page', fn () => 'protected');

        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $this->get('/test-protected-page')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/test-protected-page');
    }

    public function test_login_does_not_set_a_flash_success_message(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertFalse(session()->has('success'));
        $this->assertFalse(session()->has('status'));
    }

    public function test_email_is_required(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => '',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertSame(
            'メールアドレスを入力してください',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_password_is_required(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'taro@example.com',
            'password' => '',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('password');
        $this->assertSame(
            'パスワードを入力してください',
            session('errors')->first('password')
        );
        $this->assertGuest();
    }

    public function test_login_fails_with_an_incorrect_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertSame(
            'ログイン情報が登録されていません。',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_login_fails_with_an_unregistered_email(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'not-registered@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertSame(
            'ログイン情報が登録されていません。',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_validation_errors_keep_the_previous_input_except_password(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'taro@example.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors('password');
        $response->assertSessionHas('_old_input', function ($old) {
            return $old['email'] === 'taro@example.com'
                && ! isset($old['password']);
        });
    }
}
