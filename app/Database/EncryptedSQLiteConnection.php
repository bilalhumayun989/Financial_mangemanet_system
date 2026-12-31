<?php

namespace App\Database;

use Illuminate\Database\SQLiteConnection;

class EncryptedSQLiteConnection extends SQLiteConnection
{
    use EncryptsColumns;
}
