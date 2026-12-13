<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::firstWhere('email', 'test@example.com');
        $this->assertNotSame('password', $user->password, 'Password must be stored hashed.');
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertSame(6, $user->categories()->where('type', 'income')->count());
        $this->assertSame(8, $user->categories()->where('type', 'expense')->count());
    }

    public function test_registration_can_be_switched_off(): void
    {
        config(['fintrack.registration' => false]);

        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Intruder', 'email' => 'intruder@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Create an account');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_is_validated(): void
    {
        $this->post('/register', ['name' => '', 'email' => 'not-an-email', 'password' => 'short', 'password_confirmation' => 'other'])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_guests_cannot_open_app_pages(): void
    {
        foreach (['/dashboard', '/transactions', '/categories', '/budgets', '/savings-goals', '/analytics'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }
}
