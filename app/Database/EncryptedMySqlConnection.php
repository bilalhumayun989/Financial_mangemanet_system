<?php

namespace App\Database;

use Illuminate\Database\MySqlConnection;

class EncryptedMySqlConnection extends MySqlConnection
{
    use EncryptsColumns;
}
