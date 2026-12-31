<?php

namespace Tests\Feature\Commands;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EncryptDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_database_that_cannot_encrypt_its_tables_is_refused(): void
    {
        $this->artisan('app:encrypt-database')
            ->expectsOutput('Only MariaDB and MySQL can encrypt their tables.')
            ->assertFailed();
    }

    public function test_sessions_are_stored_encrypted(): void
    {
        $this->assertTrue(config('session.encrypt'));
    }
}
