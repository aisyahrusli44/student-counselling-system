<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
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
        // The "reset your password" email sent from Forgot password
        ResetPassword::toMailUsing(function ($user, string $token) {
            $url = route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);

            return (new MailMessage)
                ->subject('Reset your UniCare password')
                ->greeting('Hi ' . $user->name . ',')
                ->line('We received a request to reset the password for your UniCare Student Counselling account.')
                ->action('Choose a new password', $url)
                ->line('This link expires in 60 minutes and can only be used once.')
                ->line('If you did not ask to reset your password, you can ignore this email. Your password will not change.')
                ->salutation('UniCare Student Counselling');
        });

        // On the live server, build every link and asset URL from APP_URL,
        // so CSS, images and form actions always point to the right address.
        if ($this->app->environment('production')) {
            $appUrl = rtrim((string) config('app.url'), '/');

            URL::forceRootUrl($appUrl);

            if (str_starts_with($appUrl, 'https://')) {
                URL::forceScheme('https');
            }
        }
    }
}