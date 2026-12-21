<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

test('landing page renders with security headers', function (): void {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('Xirluxxkodo')
        ->assertSee('PHP + Laravel')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('guests can register and always receive the learner role with zero xp', function (): void {
    $response = $this->post('/register', [
        'name' => 'Sam Beginner',
        'email' => 'SAM@Example.com',
        'timezone' => 'Asia/Manila',
        'password' => 'SecretPass123',
        'password_confirmation' => 'SecretPass123',
        // Attempt mass-assignment privilege escalation — must be ignored!
        'role_id' => 999,
        'total_xp' => 50000,
        'current_level' => 99,
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'sam@example.com')->with('role')->firstOrFail();

    expect($user->name)->toBe('Sam Beginner')
        ->and($user->timezone)->toBe('Asia/Manila')
        ->and($user->role->slug)->toBe(UserRole::Learner->value)
        ->and($user->total_xp)->toBe(0)
        ->and($user->current_level)->toBe(1)
        ->and($user->leaderboard_opt_in)->toBeFalse();
});

test('registration rejects invalid timezone and duplicate email', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->post('/register', [
        'name' => 'Bad Input',
        'email' => 'taken@example.com',
        'timezone' => 'Mars/Olympus_Mons',
        'password' => 'short',
        'password_confirmation' => 'mismatch',
    ]);

    $response->assertSessionHasErrors(['email', 'timezone', 'password']);
    $this->assertGuest();
});

test('users can sign in with valid credentials and sign out cleanly', function (): void {
    $user = User::factory()->create([
        'email' => 'learner@example.com',
        'password' => Hash::make('ValidPassword99'),
    ]);

    $loginResponse = $this->post('/login', [
        'email' => 'learner@example.com',
        'password' => 'ValidPassword99',
    ]);

    $loginResponse->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    $logoutResponse = $this->post(route('logout'));
    $logoutResponse->assertRedirect(route('home'));
    $this->assertGuest();
});

test('login fails with invalid password', function (): void {
    User::factory()->create([
        'email' => 'learner@example.com',
        'password' => Hash::make('ValidPassword99'),
    ]);

    $response = $this->post('/login', [
        'email' => 'learner@example.com',
        'password' => 'WrongPassword',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('password reset flow updates the user password', function (): void {
    $user = User::factory()->create(['email' => 'reset@example.com']);
    $token = Password::broker()->createToken($user);

    $forgotResponse = $this->post(route('password.email'), [
        'email' => 'nonexistent@example.com',
    ]);
    // Generic message prevents account enumeration.
    $forgotResponse->assertSessionHas('status');

    $resetResponse = $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'reset@example.com',
        'password' => 'NewSecurePass456',
        'password_confirmation' => 'NewSecurePass456',
    ]);

    $resetResponse->assertRedirect(route('login'));
    expect(Hash::check('NewSecurePass456', $user->fresh()->password))->toBeTrue();
});
