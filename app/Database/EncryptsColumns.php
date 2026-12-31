<?php

namespace App\Database;

use Illuminate\Database\QueryException;
use LogicException;

/**
 * Makes a database connection hand out readable values while the tables only hold encrypted ones.
 */
trait EncryptsColumns
{
    private ?FieldCipher $fieldCipher = null;

    private ?bool $encryptsFields = null;

    public function query(): EncryptedQueryBuilder
    {
        return new EncryptedQueryBuilder($this, $this->getQueryGrammar(), $this->getPostProcessor());
    }

    public function fieldCipher(): FieldCipher
    {
        return $this->fieldCipher ??= new FieldCipher((string) config('app.key'));
    }

    /**
     * Encryption is on once the migration that locked the existing data has left its marker.
     */
    public function encryptsFields(): bool
    {
        if ($this->encryptsFields !== null) {
            return $this->encryptsFields;
        }

        try {
            $rows = parent::select('select verifier from '.$this->getTablePrefix().EncryptedColumns::MARKER_TABLE);
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '42S02' && ! str_contains($exception->getMessage(), 'no such table')) {
                throw $exception;
            }
            $rows = [];
        }
        if ($rows !== []) {
            $this->fieldCipher()->verify($rows[0]->verifier);
        }

        return $this->encryptsFields = $rows !== [];
    }

    /**
     * Look for the marker again, after a migration has added or removed it.
     */
    public function forgetFieldEncryption(): void
    {
        $this->encryptsFields = null;
    }

    public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
    {
        $this->rejectCalculationsOnEncryptedColumns($query);

        return array_map($this->decryptRow(...), parent::select($query, $bindings, $useReadPdo, $fetchUsing));
    }

    public function cursor($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
    {
        $this->rejectCalculationsOnEncryptedColumns($query);

        foreach (parent::cursor($query, $bindings, $useReadPdo, $fetchUsing) as $row) {
            yield $this->decryptRow($row);
        }
    }

    private function decryptRow(mixed $row): mixed
    {
        if (is_object($row) || is_array($row)) {
            foreach ($row as &$value) {
                if (FieldCipher::isEncrypted($value)) {
                    $value = $this->fieldCipher()->decrypt($value);
                }
            }
            unset($value);

            return $row;
        }

        return FieldCipher::isEncrypted($row) ? $this->fieldCipher()->decrypt($row) : $row;
    }

    /**
     * A total of encrypted text would silently be zero, so such a query stops with an error instead.
     */
    private function rejectCalculationsOnEncryptedColumns(string $query): void
    {
        if (preg_match_all('/\b(?:sum|avg|min|max|lower|upper|trim)\s*\(([^()]*)/i', $query, $calculations) === 0 || ! $this->encryptsFields()) {
            return;
        }

        foreach ($calculations[1] as $expression) {
            preg_match_all('/[a-z_]+/i', $expression, $words);
            foreach ($words[0] as $word) {
                if (EncryptedColumns::isKnownName($word)) {
                    throw new LogicException("The column {$word} is encrypted, so the database cannot calculate with it. Read the rows and calculate in PHP.");
                }
            }
        }
    }
}
