<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_reset_password_email_uses_custom_etugon_template(): void
    {
        $user = User::factory()->create([
            'name' => 'Juan Dela Cruz',
            'first_name' => 'Juan',
            'email' => 'juan@dahican.ph',
        ]);

        $token = 'sample-reset-token-123';
        $notification = new ResetPassword($token);
        $mailMessage = $notification->toMail($user);

        $this->assertSame('Reset Your e-Tugon Password', $mailMessage->subject);
        $this->assertSame(['emails.reset-password', 'emails.reset-password-text'], $mailMessage->view);

        $expectedUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ], false));
        $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        $html = view($mailMessage->view[0], $mailMessage->viewData)->render();
        $text = view($mailMessage->view[1], $mailMessage->viewData)->render();

        $this->assertStringContainsString('Hello Juan,', $html);
        $this->assertStringContainsString('Reset Password', $html);
        $this->assertStringContainsString($expectedUrl, $html);
        $this->assertStringContainsString((string) $expireMinutes, $html);
        $this->assertStringContainsString('e-Tugon • Barangay Dahican, City of Mati', $html);
        $this->assertStringNotContainsString('Laravel', $html);

        $this->assertStringContainsString('Hello Juan,', $text);
        $this->assertStringContainsString($expectedUrl, $text);
        $this->assertStringContainsString((string) $expireMinutes, $text);
        $this->assertStringContainsString('e-Tugon • Barangay Dahican, City of Mati', $text);
        $this->assertStringNotContainsString('Laravel', $text);
    }
}
