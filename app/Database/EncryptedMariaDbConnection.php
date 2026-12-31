<?php

namespace App\Database;

use Illuminate\Database\MariaDbConnection;

class EncryptedMariaDbConnection extends MariaDbConnection
{
    use EncryptsColumns;
}
