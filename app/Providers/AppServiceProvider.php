<?php

namespace App\Providers;

use App\Mail\Transport\BrevoTransport;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('brevo', function () {
            return new BrevoTransport((string) config('services.brevo.key'));
        });

        if (app()->isProduction()) {
            $appUrl = trim((string) config('app.url'));

            if ($appUrl !== '') {
                URL::forceRootUrl($appUrl);

                if (str_starts_with(strtolower($appUrl), 'https://')) {
                    URL::forceScheme('https');
                }
            }
        }

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Reset Your e-Tugon Password')
                ->view(['emails.reset-password', 'emails.reset-password-text'], [
                    'user' => $notifiable,
                    'resetUrl' => $url,
                    'expireMinutes' => $expireMinutes,
                ]);
        });
    }
}
