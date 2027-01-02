<?php

namespace App\Providers;

use App\Database\EncryptedMariaDbConnection;
use App\Database\EncryptedMySqlConnection;
use App\Database\EncryptedSQLiteConnection;
use App\Demo\DemoSite;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Connection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DemoSite::class);
        Connection::resolverFor('mysql', fn (...$arguments) => new EncryptedMySqlConnection(...$arguments));
        Connection::resolverFor('mariadb', fn (...$arguments) => new EncryptedMariaDbConnection(...$arguments));
        Connection::resolverFor('sqlite', fn (...$arguments) => new EncryptedSQLiteConnection(...$arguments));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The link uses APP_URL, never the address of the request, which a stranger could fake.
        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => (new MailMessage)
            ->subject('Set a new password · QYH')
            ->view(['emails.password-reset', 'emails.password-reset-text'], [
                'name' => $user->name,
                'url' => rtrim((string) config('app.url'), '/').route('password.reset', ['token' => $token, 'email' => $user->email], false),
                'minutes' => config('auth.passwords.users.expire'),
            ]));
    }
}
