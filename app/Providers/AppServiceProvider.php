<?php

namespace App\Providers;

use App\Database\EncryptedMariaDbConnection;
use App\Database\EncryptedMySqlConnection;
use App\Database\EncryptedSQLiteConnection;
use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Connection::resolverFor('mysql', fn (...$arguments) => new EncryptedMySqlConnection(...$arguments));
        Connection::resolverFor('mariadb', fn (...$arguments) => new EncryptedMariaDbConnection(...$arguments));
        Connection::resolverFor('sqlite', fn (...$arguments) => new EncryptedSQLiteConnection(...$arguments));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
