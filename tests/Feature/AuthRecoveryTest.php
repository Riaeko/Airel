<?php

use App\Livewire\WorkspaceShell;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

it('sends password reset link without leaking whether an email exists', function (): void {
    Notification::fake();

    $user = User::factory()->create(['email' => 'owner@airel.test']);

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Forgot your password?');

    // Existing account receives notification and generic neutral status
    $existingResponse = $this->post(route('password.email'), ['email' => 'owner@airel.test']);
    $existingResponse->assertRedirect();
    $existingStatus = session('status');

    Notification::assertSentTo($user, ResetPasswordNotification::class);

    // Nonexistent email returns the exact same neutral status (anti-enumeration)
    $unknownResponse = $this->post(route('password.email'), ['email' => 'nobody@airel.test']);
    $unknownResponse->assertRedirect();

    expect(session('status'))->toBe($existingStatus);
});

it('resets password with a valid token, revokes active sessions, and rejects invalid tokens', function (): void {
    $user = User::factory()->create([
        'email' => 'recover@airel.test',
        'password' => Hash::make('old-password-123'),
        'remember_token' => 'old-remember-token-value',
    ]);

    DB::table('sessions')->insert([
        'id' => 'stale-session-001',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => 'a:0:{}',
        'last_activity' => time(),
    ]);

    $token = PasswordBroker::createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('Set new password');

    // Invalid token must fail
    $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'new-secure-pass123',
        'password_confirmation' => 'new-secure-pass123',
    ])->assertSessionHasErrors(['email']);

    // Valid token resets password, rotates remember_token, and clears sessions
    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-secure-pass123',
        'password_confirmation' => 'new-secure-pass123',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $user->refresh();

    expect(Hash::check('new-secure-pass123', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('old-remember-token-value')
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});

it('respects EMAIL_VERIFICATION_REQUIRED toggle for workspace access and signed verification links', function (): void {
    Notification::fake();

    // When disabled, unverified user can open workspace immediately
    config(['app.email_verification_required' => false]);

    $unverified = User::factory()->unverified()->create();
    Workspace::factory()->for($unverified)->create();

    $this->actingAs($unverified)
        ->get(route('workspace'))
        ->assertOk();

    // When enabled, registration sends verification email and unverified users are gated
    config(['app.email_verification_required' => true]);

    $this->actingAs($unverified)
        ->get(route('workspace'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($unverified)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('Verify your email');

    $this->actingAs($unverified)
        ->post(route('verification.send'))
        ->assertRedirect();

    Notification::assertSentTo($unverified, VerifyEmailNotification::class);

    // Fulfill signed verification URL
    $verifyUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(30),
        ['id' => $unverified->id, 'hash' => sha1($unverified->getEmailForVerification())]
    );

    $this->actingAs($unverified)
        ->get($verifyUrl)
        ->assertRedirect(route('workspace'));

    expect($unverified->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->actingAs($unverified->fresh())
        ->get(route('workspace'))
        ->assertOk();
});

it('requires current password only when changing email, resets verification, and revokes other sessions on password change', function (): void {
    $user = User::factory()->create([
        'name' => 'Original Name',
        'email' => 'verified@airel.test',
        'email_verified_at' => now(),
        'password' => Hash::make('secret-pass-123'),
    ]);
    $workspace = Workspace::factory()->for($user)->create();

    // Changing only name does NOT require current password and keeps verification intact
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openSettingsModal', 'account')
        ->set('settingsProfileName', 'Updated Name Only')
        ->call('updateAccountProfile')
        ->assertHasNoErrors();

    expect($user->fresh()->name)->toBe('Updated Name Only')
        ->and($user->fresh()->hasVerifiedEmail())->toBeTrue();

    // Changing email without password or with wrong password must fail
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openSettingsModal', 'account')
        ->set('settingsProfileEmail', 'new-email@airel.test')
        ->call('updateAccountProfile')
        ->assertHasErrors(['settingsProfileCurrentPassword'])
        ->set('settingsProfileCurrentPassword', 'wrong-password')
        ->call('updateAccountProfile')
        ->assertHasErrors(['settingsProfileCurrentPassword'])
        ->set('settingsProfileCurrentPassword', 'secret-pass-123')
        ->call('updateAccountProfile')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->email)->toBe('new-email@airel.test')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    // Seed another device session and confirm password update revokes it
    DB::table('sessions')->insert([
        'id' => 'other-device-session-xyz',
        'user_id' => $user->id,
        'ip_address' => '10.0.0.5',
        'user_agent' => 'OtherDevice',
        'payload' => 'a:0:{}',
        'last_activity' => time(),
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openSettingsModal', 'account')
        ->set('settingsCurrentPassword', 'secret-pass-123')
        ->set('settingsNewPassword', 'rotated-pass-456')
        ->set('settingsNewPasswordConfirmation', 'rotated-pass-456')
        ->call('updateAccountPassword')
        ->assertHasNoErrors();

    expect(DB::table('sessions')->where('id', 'other-device-session-xyz')->exists())->toBeFalse();
});
