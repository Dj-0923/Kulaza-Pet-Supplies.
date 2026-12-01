<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Test Admin',
        'email' => 'test-admin@kulaza.local',
        'username' => 'test_admin',
        'role' => 'admin',
        'password' => 'current-password-123',
    ]);

    $this->actingAs($this->user);
});

test('authenticated users can view their profile and change password', function () {
    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('Account details')
        ->assertSee('Test Admin')
        ->assertSee('Save profile')
        ->assertSee('name="email"', false)
        ->assertSee('Gmail API sending setup')
        ->assertDontSee('Gmail OAuth credentials are stored as Render environment variables and are never shown here.')
        ->assertSee('GMAIL_OAUTH_CLIENT_ID')
        ->assertSee('data-toggle-password', false)
        ->assertSee('aria-hidden="true" class="hidden"><path d="M2 12s3.6-7', false)
        ->assertSee('data-eye-off viewBox="0 0 24 24"', false)
        ->assertSee("button.querySelector('[data-eye]').classList.toggle('hidden', !showing);", false)
        ->assertSee("button.querySelector('[data-eye-off]').classList.toggle('hidden', showing);", false)
        ->assertSee('Change password')
        ->assertSee('name="current_password"', false)
        ->assertSee('name="password_confirmation"', false);

    $this->put(route('profile.password'), [
        'current_password' => 'current-password-123',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertRedirect(route('profile'))
        ->assertSessionHas('status', 'Password changed successfully.');

    expect(Hash::check('new-password-456', $this->user->fresh()->password))->toBeTrue();
});

test('profile shows Gmail API as configured only when OAuth credentials are present', function () {
    config([
        'mail.default' => 'gmail_api',
        'mail.from.address' => 'sender@gmail.com',
        'services.gmail.client_id' => 'test-client-id',
        'services.gmail.client_secret' => 'test-client-secret',
        'services.gmail.refresh_token' => 'test-refresh-token',
        'services.gmail.from_address' => 'sender@gmail.com',
    ]);

    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('Gmail API is configured to send as sender@gmail.com.')
        ->assertDontSee('test-client-secret');

    config(['services.gmail.refresh_token' => null]);

    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('Gmail API is not configured.');
});

test('users can update their name and username', function () {
    $this->put(route('profile.update'), [
        'name' => 'Updated Admin',
        'username' => 'updated_admin',
        'email' => 'test-admin@kulaza.local',
    ])->assertRedirect(route('profile'))
        ->assertSessionHas('status', 'Profile updated successfully.');

    expect($this->user->fresh()->name)->toBe('Updated Admin')
        ->and($this->user->fresh()->username)->toBe('updated_admin');
});

test('users can change their recovery email after confirming their password', function () {
    $this->put(route('profile.update'), [
        'name' => 'Test Admin',
        'username' => 'test_admin',
        'email' => 'admin@gmail.com',
        'current_password' => 'current-password-123',
    ])->assertRedirect(route('profile'))
        ->assertSessionHas('status', 'Profile updated successfully.');

    expect($this->user->fresh()->email)->toBe('admin@gmail.com');
});

test('changing recovery email requires current password and a unique valid address', function () {
    User::create([
        'name' => 'Another User',
        'email' => 'another-user@kulaza.local',
        'username' => 'another_user',
        'role' => 'staff',
        'password' => 'another-password-123',
    ]);

    $this->from(route('profile'))->put(route('profile.update'), [
        'name' => 'Test Admin',
        'username' => 'test_admin',
        'email' => 'admin@gmail.com',
    ])->assertRedirect(route('profile'))
        ->assertSessionHasErrors('current_password');

    $this->from(route('profile'))->put(route('profile.update'), [
        'name' => 'Test Admin',
        'username' => 'test_admin',
        'email' => 'another-user@kulaza.local',
        'current_password' => 'current-password-123',
    ])->assertRedirect(route('profile'))
        ->assertSessionHasErrors('email');

    expect($this->user->fresh()->email)->toBe('test-admin@kulaza.local');
});

test('profile update rejects duplicate usernames and invalid names', function () {
    User::create([
        'name' => 'Another User',
        'email' => 'another-user@kulaza.local',
        'username' => 'another_user',
        'role' => 'staff',
        'password' => 'another-password-123',
    ]);

    $this->from(route('profile'))->put(route('profile.update'), [
        'name' => '',
        'username' => 'another_user',
        'email' => 'test-admin@kulaza.local',
    ])->assertRedirect(route('profile'))
        ->assertSessionHasErrors(['name', 'username']);

    expect($this->user->fresh()->name)->toBe('Test Admin')
        ->and($this->user->fresh()->username)->toBe('test_admin');
});

test('password change rejects an incorrect current password or invalid new password', function () {
    $this->from(route('profile'))->put(route('profile.password'), [
        'current_password' => 'wrong-current-password',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertRedirect(route('profile'))
        ->assertSessionHasErrors('current_password');

    $this->from(route('profile'))->put(route('profile.password'), [
        'current_password' => 'current-password-123',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertRedirect(route('profile'))
        ->assertSessionHasErrors(['password']);

    expect(Hash::check('current-password-123', $this->user->fresh()->password))->toBeTrue();
});

test('staff cannot access profile pages or profile actions', function () {
    $staff = User::create([
        'name' => 'Test Staff',
        'email' => 'test-staff@kulaza.local',
        'username' => 'test_staff',
        'role' => 'staff',
        'password' => 'current-password-123',
    ]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('>Profile</span>', false);

    $this->get(route('profile'))->assertForbidden();
    $this->put(route('profile.update'), [
        'name' => 'Changed Name',
        'username' => 'changed_name',
        'email' => 'test-staff@kulaza.local',
    ])->assertForbidden();
    $this->put(route('profile.password'), [
        'current_password' => 'current-password-123',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertForbidden();
});
