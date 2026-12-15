<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_requires_old_password_and_logs_out(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123']);
        $this->actingAs($user)->postJson('/api/change-password', ['current_password' => 'wrong', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])->assertUnprocessable();
        $this->postJson('/api/change-password', ['current_password' => 'OldPassword123', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])->assertOk();
        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'OldPassword123'])->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'NewPassword123'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'PASSWORD_CHANGE', 'actor_id' => $user->id]);
        $this->assertStringNotContainsString('NewPassword123', AuditLog::all()->toJson());
        $this->assertStringNotContainsString($user->fresh()->password, AuditLog::all()->toJson());
    }

    public function test_reset_link_and_token_are_single_use_and_non_enumerating(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $message = $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk()->json('message');
        $this->postJson('/api/forgot-password', ['email' => 'missing@example.com'])->assertOk()->assertJsonPath('message', $message);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });
        $payload = ['email' => $user->email, 'token' => $token, 'password' => 'ResetPassword123', 'password_confirmation' => 'ResetPassword123'];
        $this->postJson('/api/reset-password', $payload)->assertOk();
        $this->postJson('/api/reset-password', $payload)->assertUnprocessable();
        $this->assertTrue(Hash::check('ResetPassword123', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'PASSWORD_RESET', 'actor_id' => $user->id]);
        $this->assertStringNotContainsString($token, AuditLog::all()->toJson());
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->postJson('/api/reset-password', ['email' => $user->email, 'token' => $token, 'password' => 'ResetPassword123', 'password_confirmation' => 'ResetPassword123'])->assertUnprocessable();
    }
}
