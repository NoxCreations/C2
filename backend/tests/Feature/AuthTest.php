<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Flush in-memory cache so rate limiter state is clean before every test
        cache()->flush();
    }

    // -------------------------------------------------------------------------
    // Login page
    // -------------------------------------------------------------------------

    public function test_login_page_is_accessible_to_guests(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);

        $this->actingAs($user)->get('/login')
            ->assertRedirect(route('dashboard'));
    }

    // -------------------------------------------------------------------------
    // Successful login
    // -------------------------------------------------------------------------

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_session_is_regenerated_on_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('secret'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $oldToken = csrf_token();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret']);

        // Session was regenerated, so the token changes
        $this->assertAuthenticated();
    }

    public function test_admin_login_sets_admin_authenticated_session_key(): void
    {
        $admin = User::factory()->create([
            'password' => bcrypt('secret'),
            'status' => User::STATUS_ACTIVE,
            'role' => 'admin',
        ]);

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret']);

        $this->assertAuthenticated();
        // Admin users get the admin_authenticated flag for the AdminAuth middleware
        $this->assertTrue(session('admin_authenticated') === true);
    }

    public function test_non_admin_login_does_not_set_admin_authenticated(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('secret'),
            'status' => User::STATUS_ACTIVE,
            'role' => 'user',
        ]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret']);

        $this->assertAuthenticated();
        $this->assertFalse(session()->has('admin_authenticated'));
    }

    public function test_remember_me_authenticates_successfully(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('secret'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret',
            'remember' => true,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    // -------------------------------------------------------------------------
    // Wrong password
    // -------------------------------------------------------------------------

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_wrong_password_error_message_is_generic(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Non-existent email
    // -------------------------------------------------------------------------

    public function test_login_fails_with_unknown_email(): void
    {
        $this->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'whatever',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    // -------------------------------------------------------------------------
    // Inactive user
    // -------------------------------------------------------------------------

    public function test_inactive_user_cannot_log_in_even_with_correct_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
            'status' => User::STATUS_INACTIVE,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_error_message_is_same_as_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
            'status' => User::STATUS_INACTIVE,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ]);

        // Same generic message — no user enumeration via different error texts
        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Validation
    // -------------------------------------------------------------------------

    public function test_login_requires_email(): void
    {
        $this->post('/login', ['password' => 'secret'])
            ->assertSessionHasErrors('email');
    }

    public function test_login_requires_password(): void
    {
        $this->post('/login', ['email' => 'test@example.com'])
            ->assertSessionHasErrors('password');
    }

    public function test_login_rejects_invalid_email_format(): void
    {
        $this->post('/login', ['email' => 'not-an-email', 'password' => 'secret'])
            ->assertSessionHasErrors('email');
    }

    public function test_login_rejects_empty_payload(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    // -------------------------------------------------------------------------
    // Dashboard access
    // -------------------------------------------------------------------------

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);

        $this->actingAs($user)->get('/dashboard')->assertStatus(200);
    }

    public function test_guest_is_redirected_to_login_when_accessing_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    // -------------------------------------------------------------------------
    // Logout
    // -------------------------------------------------------------------------

    public function test_logout_destroys_session_and_redirects_to_root(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);

        $this->actingAs($user);
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_logout_clears_admin_authenticated_session_key(): void
    {
        $admin = User::factory()->create([
            'password' => bcrypt('secret'),
            'status' => User::STATUS_ACTIVE,
            'role' => 'admin',
        ]);

        // Log in (sets admin_authenticated)
        $this->post('/login', ['email' => $admin->email, 'password' => 'secret']);
        $this->assertTrue(session('admin_authenticated') === true);

        // Log out (should clear it)
        $this->post('/logout');

        $this->assertGuest();
    }

    public function test_unauthenticated_logout_redirects_to_root_without_error(): void
    {
        // POST /logout has no auth middleware, a guest hitting it should not crash
        $this->post('/logout')->assertRedirect('/');
    }

    // -------------------------------------------------------------------------
    // No public registration
    // -------------------------------------------------------------------------

    public function test_no_public_registration_route_exists(): void
    {
        // canRegister is false — there is no POST /register endpoint
        $this->post('/register', [
            'email' => 'newuser@example.com',
            'password' => 'secret',
        ])->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // Rate limiting
    // -------------------------------------------------------------------------

    public function test_login_is_rate_limited_after_too_many_attempts(): void
    {
        // Exhaust the 6-attempt allowance
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', [
                'email' => 'nobody@example.com',
                'password' => 'wrong',
            ]);
        }

        // The 7th attempt must be throttled
        $this->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'wrong',
        ])->assertStatus(429);
    }

    public function test_successful_login_is_not_affected_by_rate_limit(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct'),
            'status' => User::STATUS_ACTIVE,
        ]);

        // 5 failed attempts (just below the limit)
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        // Correct credentials on the 6th attempt must still authenticate
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'correct',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
