<?php

declare(strict_types=1);

use App\Livewire\ThemePreferenceToggle;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('guests are redirected away from protected learner and admin pages', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('settings.index'))->assertRedirect(route('login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('learners can access dashboard and settings but are forbidden from admin panel', function (): void {
    $learner = User::factory()->create();

    $this->actingAs($learner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($learner->name);

    $this->actingAs($learner)
        ->get(route('settings.index'))
        ->assertOk();

    $this->actingAs($learner)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('admins can access admin panel and see user counts', function (): void {
    $admin = User::factory()->admin()->create();
    User::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Platform Analytics')
        ->assertSee($admin->email);
});

test('users can update profile preferences and password in settings', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('OldPassword123'),
        'leaderboard_opt_in' => false,
    ]);

    $this->actingAs($user)
        ->put(route('settings.profile'), [
            'name' => 'Updated Learner',
            'timezone' => 'Asia/Singapore',
            'theme_preference' => 'dark',
            'leaderboard_opt_in' => '1',
        ])
        ->assertSessionHas('status');

    $user->refresh();
    expect($user->name)->toBe('Updated Learner')
        ->and($user->timezone)->toBe('Asia/Singapore')
        ->and($user->theme_preference)->toBe('dark')
        ->and($user->leaderboard_opt_in)->toBeTrue();

    $this->actingAs($user)
        ->put(route('settings.password'), [
            'current_password' => 'OldPassword123',
            'password' => 'FreshPassword789',
            'password_confirmation' => 'FreshPassword789',
        ])
        ->assertSessionHas('status');

    expect(Hash::check('FreshPassword789', $user->fresh()->password))->toBeTrue();
});

test('livewire theme toggle persists valid preferences and ignores invalid values', function (): void {
    $user = User::factory()->create(['theme_preference' => 'light']);

    Livewire::actingAs($user)
        ->test(ThemePreferenceToggle::class)
        ->assertSet('theme', 'light')
        ->call('setTheme', 'dark')
        ->assertSet('theme', 'dark')
        ->assertDispatched('codequest-theme-changed', theme: 'dark')
        ->call('setTheme', 'invalid-theme')
        ->assertSet('theme', 'dark');

    expect($user->fresh()->theme_preference)->toBe('dark');
});
