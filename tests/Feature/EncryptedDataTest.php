<?php

namespace Tests\Feature;

use App\Database\EncryptedColumns;
use App\Database\FieldCipher;
use App\Models\BusinessEntry;
use App\Models\Party;
use App\Models\Role;
use App\Models\User;
use App\Models\YarnQuality;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class EncryptedDataTest extends TestCase
{
    use RefreshDatabase;

    private function party(string $name, float $limit = 0): Party
    {
        return Party::query()->create(['name' => $name, 'type' => 'Buyer', 'city' => 'Faisalabad', 'credit_limit' => $limit]);
    }

    private function entry(array $values): BusinessEntry
    {
        return BusinessEntry::query()->create(['page' => 'sale-voucher', 'entry_date' => '2026-01-05', 'description' => 'Sale', ...$values]);
    }

    /**
     * What somebody opening the table without the software sees.
     */
    private function stored(string $table, string $column, int $id): mixed
    {
        return DB::connection()->getPdo()->query("select {$column} from {$table} where id = {$id}")->fetchColumn();
    }

    public function test_every_listed_value_is_unreadable_in_the_table_and_readable_in_the_software(): void
    {
        $party = $this->party('Ali Traders', 250000);
        $entry = $this->entry(['party_id' => $party->id, 'voucher_number' => 'SV-0001', 'amount' => 1234.5, 'quantity' => 10, 'notes' => 'Urgent']);

        foreach (['name', 'city', 'credit_limit', 'opening_balance'] as $column) {
            $this->assertStringStartsWith(FieldCipher::PREFIX, $this->stored('parties', $column, $party->id));
        }
        foreach (['voucher_number', 'amount', 'quantity', 'notes', 'description'] as $column) {
            $this->assertStringStartsWith(FieldCipher::PREFIX, $this->stored('business_entries', $column, $entry->id));
        }
        $this->assertNull($this->stored('business_entries', 'remarks', $entry->id));

        $this->assertSame('Ali Traders', $party->fresh()->name);
        $this->assertSame('0.00', DB::table('parties')->value('opening_balance'));
        $this->assertSame('1234.50', DB::table('business_entries')->value('amount'));
        $this->assertSame('Urgent', $entry->fresh()->notes);
    }

    public function test_updates_are_locked_too(): void
    {
        $entry = $this->entry(['amount' => 10, 'sold_to' => 'Old name']);

        BusinessEntry::query()->whereKey($entry->id)->update(['sold_to' => 'New name']);
        $entry->fresh()->update(['amount' => 99.999]);

        $this->assertStringStartsWith(FieldCipher::PREFIX, $this->stored('business_entries', 'sold_to', $entry->id));
        $this->assertSame('New name', $entry->fresh()->sold_to);
        $this->assertSame('100.00', DB::table('business_entries')->value('amount'));
    }

    public function test_searching_works_on_locked_values(): void
    {
        $first = $this->entry(['voucher_number' => 'SV-0001', 'amount' => 900, 'cheque_number' => 'HBL 50%', 'party_id' => $this->party('Ali Traders')->id]);
        $second = $this->entry(['voucher_number' => 'SV-0002', 'amount' => 10000]);
        $ids = fn ($query): array => $query->orderBy('id')->pluck('id')->all();

        $this->assertSame([$first->id], $ids(BusinessEntry::query()->where('voucher_number', 'sv-0001')));
        $this->assertSame([$second->id], $ids(BusinessEntry::query()->where('voucher_number', '!=', 'SV-0001')));
        $this->assertSame([$first->id, $second->id], $ids(BusinessEntry::query()->whereIn('voucher_number', ['SV-0001', 'SV-0002'])));
        $this->assertSame([$second->id], $ids(BusinessEntry::query()->whereNotIn('voucher_number', ['SV-0001', 'SV-0009'])));
        $this->assertSame([], $ids(BusinessEntry::query()->whereIn('voucher_number', [])));
        $this->assertSame([$second->id], $ids(BusinessEntry::query()->where('voucher_number', 'like', '%0002')));
        $this->assertSame([$first->id], $ids(BusinessEntry::query()->where('cheque_number', 'like', 'hbl 50\%')));
        $this->assertSame([$second->id], $ids(BusinessEntry::query()->where('amount', '>', 1000)));
        $this->assertSame([$first->id], $ids(BusinessEntry::query()->whereBetween('amount', [100, 900])));
        $this->assertSame([$first->id], $ids(BusinessEntry::query()->where('amount', 900)));
        $this->assertSame([$second->id], $ids(BusinessEntry::query()->whereNull('cheque_number')));
        $this->assertSame([$first->id], $ids(BusinessEntry::query()->whereHas('party', fn ($party) => $party->where('name', 'ali traders')->where('city', 'like', 'fais%'))));
        $this->assertSame([$first->id, $second->id], $ids(BusinessEntry::query()->where(fn ($query) => $query->where('amount', '<', 1000)->orWhere('voucher_number', 'SV-0002'))));
    }

    public function test_sorting_limits_and_totals_use_the_real_values(): void
    {
        foreach (['beta' => 9, 'Alpha' => 100, 'gamma' => 20.25] as $name => $limit) {
            $this->party($name, $limit);
        }

        $this->assertSame(['Alpha', 'beta', 'gamma'], Party::query()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['Alpha', 'gamma'], Party::query()->orderByDesc('credit_limit')->limit(2)->pluck('name')->all());
        $this->assertSame('gamma', Party::query()->orderBy('credit_limit')->offset(1)->first()->name);
        $this->assertSame(['id', 'name'], array_keys(Party::query()->orderBy('credit_limit')->first(['id', 'name'])->getAttributes()));
        $this->assertSame(['gamma', 'beta'], Party::query()->orderBy('type')->orderByDesc('name')->paginate(2)->getCollection()->pluck('name')->all());
        $this->assertSame('129.25', DB::table('parties')->sum('credit_limit'));
        $this->assertEquals(43.083333, DB::table('parties')->avg('credit_limit'));
        $this->assertSame('100.00', DB::table('parties')->max('credit_limit'));
        $this->assertSame('9.00', DB::table('parties')->min('credit_limit'));
        $this->assertSame(0, DB::table('parties')->where('id', 0)->sum('credit_limit'));
    }

    public function test_a_calculation_the_database_cannot_do_stops_instead_of_giving_a_wrong_total(): void
    {
        $this->expectException(LogicException::class);

        DB::table('journal_lines')->selectRaw('SUM(debit) as total')->first();
    }

    public function test_a_repeated_sku_is_still_refused_by_the_table(): void
    {
        YarnQuality::query()->create(['sku' => '1000', 'name' => '30s', 'name_key' => '30s']);

        $this->expectException(UniqueConstraintViolationException::class);
        YarnQuality::query()->create(['sku' => '1000', 'name' => '40s', 'name_key' => '40s']);
    }

    public function test_login_ignores_capital_letters_in_the_email(): void
    {
        User::factory()->create(['email' => 'owner@example.com', 'password' => 'secret-pass']);

        $this->post(route('login'), ['email' => 'Owner@Example.com', 'password' => 'secret-pass'])->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_the_migration_opens_and_locks_saved_data_without_changing_it(): void
    {
        $party = $this->party('Ali Traders', 250000);
        $entry = $this->entry(['voucher_number' => 'SV-0001', 'amount' => 1234.5]);
        $before = [DB::table('parties')->get()->all(), DB::table('business_entries')->get()->all()];
        $migration = require glob(database_path('migrations/*_encrypt_saved_data.php'))[0];

        $migration->down();
        $this->assertSame('Ali Traders', $this->stored('parties', 'name', $party->id));
        $this->assertEquals(1234.5, $this->stored('business_entries', 'amount', $entry->id));

        $migration->up();
        $this->assertStringStartsWith(FieldCipher::PREFIX, $this->stored('parties', 'name', $party->id));
        $this->assertSame(1, DB::table(EncryptedColumns::MARKER_TABLE)->count());
        $this->assertEquals($before, [DB::table('parties')->get()->all(), DB::table('business_entries')->get()->all()]);
    }

    public function test_role_permissions_are_locked_and_the_migration_can_be_undone(): void
    {
        $role = Role::query()->create(['name' => 'Cashier', 'permissions' => ['cash-payment' => ['see', 'add']]]);
        $this->assertStringStartsWith(FieldCipher::PREFIX, $this->stored('roles', 'permissions', $role->id));
        $this->assertTrue($role->fresh()->allows('cash-payment', 'add'));
        $migration = require glob(database_path('migrations/*_encrypt_role_permissions.php'))[0];

        $migration->down();
        $this->assertSame('{"cash-payment":["see","add"]}', $this->stored('roles', 'permissions', $role->id));

        $migration->up();
        $this->assertStringStartsWith(FieldCipher::PREFIX, $this->stored('roles', 'permissions', $role->id));
        $this->assertSame(['cash-payment' => ['see', 'add']], $role->fresh()->permissions);
    }

    /**
     * A new column must be added to EncryptedColumns. Only what the database itself needs to find,
     * sort and connect records may stay readable, and has to be named here on purpose.
     */
    public function test_every_column_is_encrypted_or_readable_on_purpose(): void
    {
        $frameworkTables = ['cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'migrations', 'sessions', EncryptedColumns::MARKER_TABLE];
        $readable = [
            'business_entries' => ['page', 'entry_date', 'due_date', 'invoice_sale_date', 'confirmed_at', 'lifted', 'posted', 'invoice_sold', 'freight', 'confirmation_override'],
            'cash_reconciliations' => ['reconciled_on', 'is_opening'],
            'chart_accounts' => ['code', 'category', 'normal_balance', 'party_type', 'party_code_start', 'party_code_end', 'subaccount_code_start', 'subaccount_code_end', 'extra_code_blocks', 'posting_role', 'is_active', 'is_system', 'sort_order'],
            'journal_entries' => ['entry_date', 'posted_at'],
            'parties' => ['type', 'account_code', 'legacy_account_code'],
            'password_reset_tokens' => ['token'],
            'users' => ['email_verified_at', 'password', 'remember_token', 'is_owner', 'is_active'],
            'yarn_qualities' => ['is_active'],
            'year_end_closes' => ['from_date', 'to_date', 'status', 'closed_by', 'reopened_by', 'closed_at', 'reopened_at'],
        ];

        $forgotten = [];
        foreach (array_diff(Schema::getTableListing(schemaQualified: false), $frameworkTables) as $table) {
            foreach (Schema::getColumnListing($table) as $column) {
                $isLink = $column === 'id' || str_ends_with($column, '_id') || in_array($column, ['created_at', 'updated_at'], true);
                if (! $isLink && ! EncryptedColumns::has($table, $column) && ! in_array($column, $readable[$table] ?? [], true)) {
                    $forgotten[] = "{$table}.{$column}";
                }
            }
        }

        $this->assertSame([], $forgotten, 'These columns would be saved readable. Add them to EncryptedColumns and lock their saved values in a migration.');
    }

    public function test_another_app_key_cannot_open_the_data(): void
    {
        $locked = new FieldCipher('base64:'.base64_encode(random_bytes(32)))->encrypt('Ali Traders');

        $this->expectException(RuntimeException::class);
        new FieldCipher('base64:'.base64_encode(random_bytes(32)))->decrypt($locked);
    }
}
