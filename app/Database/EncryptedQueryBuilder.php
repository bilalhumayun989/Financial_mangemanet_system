<?php

namespace App\Database;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Arr;
use Illuminate\Support\LazyCollection;
use LogicException;

/**
 * Lets the application query encrypted columns as if they were plain. Values are locked before they
 * are written; searching, sorting and totals the database cannot do on locked values are done here.
 */
class EncryptedQueryBuilder extends Builder
{
    private const ORDER_ALIAS = 'encrypted_order_';

    /**
     * Tables of the surrounding query by alias, for conditions inside nested closures.
     *
     * @var array<string, string>
     */
    private array $outerTables = [];

    public function where($column, $operator = null, $value = null, $boolean = 'and')
    {
        if (is_array($column) || $column instanceof Closure) {
            return parent::where(...func_get_args());
        }

        [$value, $operator] = $this->prepareValueAndOperator($value, $operator, func_num_args() === 2);
        $target = is_string($column) ? $this->encryptedColumn($column) : null;
        if ($target === null || ($value === null && $operator !== null)) {
            return parent::where($column, $operator, $value, $boolean);
        }
        if ($operator === null || $this->invalidOperator($operator)) {
            [$value, $operator] = [$operator ?? $value, '='];
        }
        if ($this->isQueryable($value) || $value instanceof Expression) {
            throw new LogicException("The encrypted column {$column} can only be compared with a value.");
        }

        [$table, $name] = $target;
        $operator = strtolower($operator);
        if (EncryptedColumns::isSearchable($table, $name) && in_array($operator, ['=', '!=', '<>'], true)) {
            return $this->whereFingerprints($column, [$value], $boolean, $operator !== '=');
        }

        $matches = match ($operator) {
            '=', '<=>' => fn (string $saved): bool => $this->compareSaved($target, $saved, $value) === 0,
            '!=', '<>' => fn (string $saved): bool => $this->compareSaved($target, $saved, $value) !== 0,
            '>' => fn (string $saved): bool => $this->compareSaved($target, $saved, $value) > 0,
            '>=' => fn (string $saved): bool => $this->compareSaved($target, $saved, $value) >= 0,
            '<' => fn (string $saved): bool => $this->compareSaved($target, $saved, $value) < 0,
            '<=' => fn (string $saved): bool => $this->compareSaved($target, $saved, $value) <= 0,
            'like', 'ilike' => fn (string $saved): bool => $this->isLike($saved, (string) $value),
            'not like', 'not ilike' => fn (string $saved): bool => ! $this->isLike($saved, (string) $value),
            default => throw new LogicException("The encrypted column {$column} cannot be compared with {$operator}."),
        };

        return $this->whereSavedValue($column, $target, $matches, $boolean);
    }

    public function whereLike($column, $value, $caseSensitive = false, $boolean = 'and', $not = false)
    {
        $target = is_string($column) ? $this->encryptedColumn($column) : null;
        if ($target === null) {
            return parent::whereLike($column, $value, $caseSensitive, $boolean, $not);
        }

        return $this->whereSavedValue($column, $target, fn (string $saved): bool => $this->isLike($saved, (string) $value, $caseSensitive) !== $not, $boolean);
    }

    public function whereIn($column, $values, $boolean = 'and', $not = false)
    {
        $target = is_string($column) ? $this->encryptedColumn($column) : null;
        if ($target === null) {
            return parent::whereIn($column, $values, $boolean, $not);
        }
        if ($this->isQueryable($values)) {
            if (EncryptedColumns::isSearchable(...$target)) {
                return parent::whereIn($column, $values, $boolean, $not);
            }
            throw new LogicException("The encrypted column {$column} can only be compared with values.");
        }

        $values = array_values($values instanceof Arrayable ? $values->toArray() : Arr::wrap($values));
        if ($values !== [] && EncryptedColumns::isSearchable(...$target)) {
            return $this->whereFingerprints($column, $values, $boolean, $not);
        }

        return $this->whereSavedValue($column, $target, fn (string $saved): bool => array_any($values, fn (mixed $value): bool => $value !== null && $this->compareSaved($target, $saved, $value) === 0) !== $not, $boolean);
    }

    public function whereBetween($column, iterable $values, $boolean = 'and', $not = false)
    {
        $target = is_string($column) ? $this->encryptedColumn($column) : null;
        if ($target === null) {
            return parent::whereBetween($column, $values, $boolean, $not);
        }

        [$from, $to] = array_values(is_array($values) ? $values : iterator_to_array($values, false));

        return $this->whereSavedValue($column, $target, fn (string $saved): bool => ($this->compareSaved($target, $saved, $from) >= 0
            && $this->compareSaved($target, $saved, $to) <= 0) !== $not, $boolean);
    }

    public function whereColumn($first, $operator = null, $second = null, $boolean = 'and')
    {
        if (! is_array($first)) {
            [$left, $right] = [$first, func_num_args() === 2 || $this->invalidOperator($operator) ? $operator : $second];
            $targets = array_map(fn ($column): ?array => is_string($column) ? $this->encryptedColumn($column, false) : null, [$left, $right]);
            foreach (array_filter($targets) as $target) {
                if (! EncryptedColumns::isSearchable(...$target) || (func_num_args() > 2 && ! in_array($operator, ['=', '!=', '<>'], true))) {
                    throw new LogicException("The encrypted column {$target[1]} cannot be compared with another column.");
                }
            }
        }

        return parent::whereColumn(...func_get_args());
    }

    public function groupBy(...$groups)
    {
        foreach (Arr::flatten($groups) as $column) {
            $target = is_string($column) ? $this->encryptedColumn($column) : null;
            if ($target !== null && ! EncryptedColumns::isSearchable(...$target)) {
                throw new LogicException("Rows cannot be grouped by the encrypted column {$column}.");
            }
        }

        return parent::groupBy(...$groups);
    }

    public function forNestedWhere()
    {
        $query = parent::forNestedWhere();
        $query->outerTables = $this->tables();

        return $query;
    }

    public function insert(array $values)
    {
        return parent::insert($this->lockRows($values));
    }

    public function insertOrIgnore(array $values)
    {
        return parent::insertOrIgnore($this->lockRows($values));
    }

    public function insertGetId(array $values, $sequence = null)
    {
        return parent::insertGetId($this->lockRow($values), $sequence);
    }

    public function update(array $values)
    {
        return parent::update($this->lockRow($values, false));
    }

    public function upsert(array $values, array|string $uniqueBy, ?array $update = null)
    {
        if ($update !== null) {
            $names = array_filter($update, is_int(...), ARRAY_FILTER_USE_KEY);
            $update = [...$names, ...$this->lockRow(array_diff_key($update, $names), false)];
        }

        return parent::upsert($this->lockRows($values), $uniqueBy, $update);
    }

    public function aggregate($function, $columns = ['*'])
    {
        $column = Arr::wrap($columns)[0] ?? '*';
        $target = is_string($column) ? $this->encryptedColumn($column) : null;
        if ($target === null || $function === 'count') {
            return parent::aggregate($function, $columns);
        }
        if ($this->groups || $this->unions || $this->distinct) {
            throw new LogicException("Read the rows to calculate the {$function} of the encrypted column {$column} in a grouped query.");
        }

        $query = $this->cloneWithout(['columns', 'orders'])->cloneWithoutBindings(['select', 'order']);
        $values = $query->pluck($column)->filter(fn (mixed $value): bool => $value !== null)->values();
        if ($values->isEmpty()) {
            return null;
        }
        if (in_array($function, ['min', 'max'], true)) {
            return $values->reduce(fn (?string $best, string $value): string => $best === null
                || ($this->compareSaved($target, $value, $best) <=> 0) === ($function === 'min' ? -1 : 1) ? $value : $best);
        }

        $sum = $values->reduce(fn (BigDecimal $total, string $value): BigDecimal => $total->plus($value), BigDecimal::zero());

        return (string) ($function === 'avg' ? $sum->dividedBy($values->count(), 6, RoundingMode::HalfUp) : $sum);
    }

    public function toSql()
    {
        if (($this->limit !== null || $this->offset !== null) && $this->ordersByEncryptedColumn()) {
            throw new LogicException('A limited subquery cannot be sorted by an encrypted column.');
        }

        return parent::toSql();
    }

    public function cursor()
    {
        return $this->ordersByEncryptedColumn() ? new LazyCollection($this->get()->all()) : parent::cursor();
    }

    protected function runSelect()
    {
        return $this->ordersByEncryptedColumn() ? $this->sortedRows() : parent::runSelect();
    }

    /**
     * Run the query unsorted, then sort and cut the opened rows the way the database would.
     *
     * @return list<object>
     */
    private function sortedRows(): array
    {
        if ($this->unions || isset($this->groupLimit) || $this->fetchUsing !== []) {
            throw new LogicException('This query cannot be sorted by an encrypted column.');
        }

        $query = $this->cloneWithout(['orders', 'limit', 'offset'])->cloneWithoutBindings(['order']);
        $query->columns ??= ['*'];
        $sorts = [];
        foreach ($this->orders as $index => $order) {
            $sql = isset($order['type']) ? $order['sql'] : $this->grammar->wrap($order['column']);
            $descending = ($order['direction'] ?? 'asc') === 'desc';
            if (isset($order['type'])) {
                if ($this->bindings['order'] !== []) {
                    throw new LogicException('A raw sort with values cannot be combined with an encrypted column.');
                }
                $descending = preg_match('/\s+desc\s*$/i', $sql) === 1;
                $sql = preg_replace('/\s+(asc|desc)\s*$/i', '', $sql);
            }
            $target = isset($order['type']) || ! is_string($order['column']) ? null : $this->encryptedColumn($order['column']);
            $sorts[] = [self::ORDER_ALIAS.$index, $descending, $target];
            $query->addSelect(new Expression($sql.' as '.$this->grammar->wrap(self::ORDER_ALIAS.$index)));
        }

        $rows = $query->runSelect();
        usort($rows, function (object $first, object $second) use ($sorts): int {
            foreach ($sorts as [$alias, $descending, $target]) {
                $result = $this->compareForSorting($target, $first->{$alias}, $second->{$alias});
                if ($result !== 0) {
                    return $descending ? -$result : $result;
                }
            }

            return 0;
        });
        $rows = array_slice($rows, $this->offset ?? 0, $this->limit);
        foreach ($rows as $row) {
            foreach ($sorts as [$alias]) {
                unset($row->{$alias});
            }
        }

        return $rows;
    }

    private function ordersByEncryptedColumn(): bool
    {
        return array_any($this->orders ?? [], fn (array $order): bool => is_string($order['column'] ?? null)
            && $this->encryptedColumn($order['column']) !== null);
    }

    private function compareForSorting(?array $target, mixed $first, mixed $second): int
    {
        if ($first === null || $second === null) {
            return ($first !== null) <=> ($second !== null);
        }
        if ($target !== null) {
            return $this->compareSaved($target, (string) $first, $second);
        }

        return is_string($first) && is_string($second) ? strcmp(mb_strtolower($first), mb_strtolower($second)) : $first <=> $second;
    }

    /**
     * Numbers by size, text by letters without regard to capitals.
     *
     * @param  array{0: string, 1: string}  $target
     */
    private function compareSaved(array $target, string $saved, mixed $value): int
    {
        $value = is_bool($value) ? (string) (int) $value : (string) $value;
        if (EncryptedColumns::decimals(...$target) !== null) {
            return BigDecimal::of($saved)->compareTo(is_numeric($value) ? BigDecimal::of($value) : BigDecimal::zero());
        }

        return strcmp(mb_strtolower(rtrim($saved)), mb_strtolower(rtrim($value))) <=> 0;
    }

    private function isLike(string $saved, string $pattern, bool $caseSensitive = false): bool
    {
        preg_match_all('/\\\\.|./us', $pattern, $characters);
        $regex = implode('', array_map(fn (string $character): string => match (true) {
            $character === '%' => '.*',
            $character === '_' => '.',
            strlen($character) > 1 && $character[0] === '\\' => preg_quote(substr($character, 1), '/'),
            default => preg_quote($character, '/'),
        }, $characters[0]));

        return preg_match('/^'.$regex.'$/Dus'.($caseSensitive ? '' : 'i'), $saved) === 1;
    }

    /**
     * Exact lookup on a searchable column: the fingerprint starts the stored value, so an index still helps.
     *
     * @param  list<mixed>  $values
     */
    private function whereFingerprints(string $column, array $values, string $boolean, bool $not): static
    {
        $patterns = array_values(array_unique(array_map(
            fn (mixed $value): string => $this->connection->fieldCipher()->searchPrefix((string) $value).'%',
            array_filter($values, fn (mixed $value): bool => $value !== null),
        )));
        if (count($patterns) === 1) {
            return parent::where(new Expression($this->grammar->wrap($column)), $not ? 'not like' : 'like', $patterns[0], $boolean);
        }

        return $this->whereNested(function (self $query) use ($column, $patterns, $not): void {
            foreach ($patterns as $pattern) {
                $query->where(new Expression($this->grammar->wrap($column)), $not ? 'not like' : 'like', $pattern, $not ? 'and' : 'or');
            }
            if ($patterns === []) {
                $query->whereRaw($not ? '1 = 1' : '0 = 1');
            }
        }, $boolean);
    }

    /**
     * Any other condition: open the column of every row and keep the ids that match.
     *
     * @param  array{0: string, 1: string}  $target
     * @param  Closure(string): bool  $matches
     */
    private function whereSavedValue(string $column, array $target, Closure $matches, string $boolean): static
    {
        [$table, $name] = $target;
        $ids = $this->newQuery()->from($table)->whereNotNull($name)->get(['id', $name])
            ->filter(fn (object $row): bool => $matches($row->{$name}))->pluck('id')->all();
        $qualifier = str_contains($column, '.') ? substr($column, 0, strrpos($column, '.')) : array_search($table, $this->tables(), true);

        return $this->whereIntegerInRaw($qualifier.'.id', $ids, $boolean);
    }

    /**
     * The table and name behind a column of this query, when that column is encrypted.
     *
     * @return array{0: string, 1: string}|null
     */
    private function encryptedColumn(string $column, bool $mustResolve = true): ?array
    {
        $separator = strrpos($column, '.');
        $name = $separator === false ? $column : substr($column, $separator + 1);
        if (! EncryptedColumns::isKnownName($name) || ! $this->connection->encryptsFields()) {
            return null;
        }

        $tables = $this->tables();
        if ($separator !== false) {
            $qualifier = substr($column, 0, $separator);
            $table = $tables[$qualifier] ?? (array_key_exists($qualifier, EncryptedColumns::all()) ? $qualifier : null);
            if ($table === null && $mustResolve) {
                throw new LogicException("The table of the column {$column} is not known, and the column may be encrypted.");
            }

            return $table !== null && EncryptedColumns::has($table, $name) ? [$table, $name] : null;
        }

        foreach ($tables as $table) {
            if (EncryptedColumns::has($table, $name)) {
                return [$table, $name];
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function tables(): array
    {
        $tables = [];
        foreach ([$this->from, ...array_map(fn ($join) => $join->table, $this->joins ?? [])] as $source) {
            if (is_string($source)) {
                $parts = preg_split('/\s+as\s+/i', trim($source));
                $tables[$parts[1] ?? $parts[0]] = $parts[0];
            }
        }

        return $tables + $this->outerTables;
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return array<array-key, mixed>
     */
    private function lockRows(array $rows): array
    {
        return is_array(reset($rows)) ? array_map($this->lockRow(...), $rows) : $this->lockRow($rows);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function lockRow(array $row, bool $isNew = true): array
    {
        $table = array_values($this->tables())[0] ?? null;
        if ($row === [] || $table === null || ! isset(EncryptedColumns::all()[$table]) || ! $this->connection->encryptsFields()) {
            return $row;
        }

        if ($isNew) {
            $row += EncryptedColumns::defaults($table);
        }
        foreach ($row as $column => $value) {
            $name = str_contains($column, '.') ? substr($column, strrpos($column, '.') + 1) : $column;
            if (EncryptedColumns::has($table, $name)) {
                $row[$column] = $this->connection->fieldCipher()->encryptFor($table, $name, $value);
            }
        }

        return $row;
    }
}
