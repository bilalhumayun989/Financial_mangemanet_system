<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Signature('app:encrypt-database {--check : Only show what is encrypted, change nothing}')]
#[Description('Encrypt every table of this database on the disk (MariaDB or MySQL with a key set up)')]
class EncryptDatabase extends Command
{
    public function handle(): int
    {
        $connection = DB::connection();
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Only MariaDB and MySQL can encrypt their tables.');

            return self::FAILURE;
        }

        $isMaria = $connection->isMaria();
        if (! $this->option('check')) {
            if (! $this->hasKey($connection, $isMaria)) {
                $this->error('The database server has no encryption key yet, so nothing was changed. Set it up first: README, section 23.');

                return self::FAILURE;
            }
            if (! $this->encrypt($connection, $isMaria)) {
                return self::FAILURE;
            }
        }

        return $this->report($connection, $isMaria);
    }

    private function hasKey(Connection $connection, bool $isMaria): bool
    {
        if ($isMaria) {
            return $connection->selectOne("select count(*) as total from information_schema.plugins where plugin_type = 'ENCRYPTION' and plugin_status = 'ACTIVE'")->total > 0;
        }

        return $connection->selectOne("select count(*) as total from performance_schema.keyring_component_status where status_key = 'Component_status' and status_value = 'Active'")->total > 0
            || $connection->selectOne("select count(*) as total from information_schema.plugins where plugin_name like 'keyring%' and plugin_status = 'ACTIVE'")->total > 0;
    }

    private function encrypt(Connection $connection, bool $isMaria): bool
    {
        $option = $isMaria ? 'ENCRYPTED=YES' : "ENCRYPTION='Y'";
        foreach ($this->tables($connection, $isMaria)->reject(fn (bool $isEncrypted): bool => $isEncrypted)->keys() as $table) {
            try {
                $connection->statement('ALTER TABLE '.$connection->getQueryGrammar()->wrap($table).' ENGINE=InnoDB '.$option);
            } catch (QueryException $exception) {
                $this->error("Table {$table} could not be encrypted: ".$exception->getPrevious()?->getMessage());

                return false;
            }
        }

        return true;
    }

    /**
     * Every table of this database and whether its file on the disk is encrypted, as the server itself reports it.
     *
     * @return Collection<string, bool>
     */
    private function tables(Connection $connection, bool $isMaria): Collection
    {
        $database = $connection->getDatabaseName();
        $encrypted = $isMaria
            ? $connection->select('select name from information_schema.innodb_tablespaces_encryption where encryption_scheme = 1 and current_key_id > 0 and name like ?', [$database.'/%'])
            : $connection->select("select name from information_schema.innodb_tablespaces where encryption = 'Y' and name like ?", [$database.'/%']);
        $encryptedNames = collect($encrypted)->map(fn (object $row): string => mb_strtolower(((array) $row)['name'] ?? ((array) $row)['NAME']))->flip();

        return collect($connection->select("select table_name as table_name from information_schema.tables where table_schema = ? and table_type = 'BASE TABLE' order by table_name", [$database]))
            ->mapWithKeys(fn (object $row): array => [$row->table_name => $encryptedNames->has(mb_strtolower($database.'/'.$row->table_name))]);
    }

    private function report(Connection $connection, bool $isMaria): int
    {
        $tables = $this->tables($connection, $isMaria);
        $this->table(['Table', 'Encrypted on disk'], $tables->map(fn (bool $isEncrypted, string $table): array => [$table, $isEncrypted ? 'Yes' : 'NO'])->values()->all());

        $settings = $isMaria
            ? ['innodb_encrypt_tables' => 'New tables', 'innodb_encrypt_log' => 'Database log', 'encrypt_tmp_files' => 'Temporary files']
            : ['default_table_encryption' => 'New tables', 'innodb_redo_log_encrypt' => 'Redo log', 'innodb_undo_log_encrypt' => 'Undo log'];
        if ($this->setting($connection, 'log_bin') === 'ON') {
            $settings[$isMaria ? 'encrypt_binlog' : 'binlog_encryption'] = 'Binary log';
        }
        $isComplete = true;
        foreach ($settings as $name => $label) {
            if (! in_array($this->setting($connection, $name), ['ON', 'FORCE'], true)) {
                $this->warn("{$label}: not encrypted. Set {$name}=ON in the database settings and restart the database.");
                $isComplete = false;
            }
        }

        $open = $tables->reject(fn (bool $isEncrypted): bool => $isEncrypted)->count();
        if ($open > 0) {
            $this->error("{$open} of {$tables->count()} tables are NOT encrypted.");

            return self::FAILURE;
        }
        $this->info("All {$tables->count()} tables are encrypted.");

        return $isComplete ? self::SUCCESS : self::FAILURE;
    }

    private function setting(Connection $connection, string $name): string
    {
        $row = $connection->selectOne('show global variables where variable_name = ?', [$name]);

        return mb_strtoupper((string) ($row->Value ?? ''));
    }
}
