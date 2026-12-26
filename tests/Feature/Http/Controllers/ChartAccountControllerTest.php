<?php

namespace Tests\Feature\Http\Controllers;

use App\Accounting\AccountCodeBlocks;
use App\Accounting\ChartAccountService;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\Party;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ChartAccountControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_chart_of_accounts_renders_the_configured_group_hierarchy(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Visible Buyer']);
        app(ChartAccountService::class)->ensurePartyAccount($buyer);

        $response = $this->get(route('accounts.report', 'chart-of-accounts'));

        $response->assertOk()
            ->assertSee('Chart Of A/C')
            ->assertSee('1000')
            ->assertSee('21000')
            ->assertSee('MISC & Commission Income')
            ->assertSee('Buyers who owe us')
            ->assertSee('Visible Buyer')
            ->assertSee('17001')
            ->assertSee('17001–17999')
            ->assertSee('Add / Edit Accounts')
            ->assertSee('Add Account');
    }

    public function test_valid_leaf_account_is_created_under_a_parent_with_a_unique_posting_role(): void
    {
        ChartAccount::query()->where('posting_role', 'other_income')->update(['posting_role' => null]);
        $parent = ChartAccount::query()->where('code', '21000')->firstOrFail();

        $response = $this->post(route('chart-accounts.store'), [
            'code' => '21003',
            'name' => 'Freight Recovery Income',
            'category' => 'other_income',
            'parent_id' => $parent->id,
            'normal_balance' => 'credit',
            'posting_role' => 'other_income',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('accounts.report', 'chart-of-accounts'));
        $this->assertDatabaseHas('chart_accounts', [
            'code' => '21003',
            'name' => 'Freight Recovery Income',
            'category' => 'other_income',
            'parent_id' => $parent->id,
            'posting_role' => 'other_income',
            'is_active' => true,
        ]);
    }

    public function test_account_creation_rejects_codes_outside_the_supported_length(): void
    {
        $this->from(route('accounts.report', 'chart-of-accounts'))
            ->post(route('chart-accounts.store'), [
                'code' => '123',
                'name' => 'Bad Code',
                'category' => 'assets',
                'normal_balance' => 'debit',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('code');

        $this->from(route('accounts.report', 'chart-of-accounts'))
            ->post(route('chart-accounts.store'), [
                'code' => '123456',
                'name' => 'Too Long',
                'category' => 'assets',
                'normal_balance' => 'debit',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseMissing('chart_accounts', ['code' => '123456']);
    }

    public function test_parent_accounts_cannot_be_assigned_posting_roles(): void
    {
        $parent = ChartAccount::query()->where('code', '15000')->firstOrFail();

        $this->from(route('accounts.report', 'chart-of-accounts'))
            ->put(route('chart-accounts.update', $parent), [
                'code' => $parent->code,
                'name' => $parent->name,
                'category' => $parent->category,
                'parent_id' => $parent->parent_id,
                'normal_balance' => $parent->normal_balance,
                'posting_role' => 'operating_expenses',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('posting_role');

        $this->assertDatabaseHas('chart_accounts', [
            'id' => $parent->id,
            'posting_role' => null,
        ]);
    }

    public function test_demo_seed_party_ledgers_are_not_shown_in_the_chart(): void
    {
        $buyer = Party::create([
            'type' => 'Buyer',
            'name' => 'Demo Seed Buyer (Seed)',
            'account_code' => 'DEMO-B-001',
        ]);
        ChartAccount::query()->create([
            'code' => '1199',
            'name' => $buyer->name,
            'category' => 'assets',
            'normal_balance' => 'debit',
            'parent_id' => ChartAccount::query()->where('party_type', 'Buyer')->firstOrFail()->id,
            'party_id' => $buyer->id,
            'is_active' => true,
            'is_system' => true,
        ]);
        DB::table('parties')->where('id', $buyer->id)->update(['legacy_account_code' => 'DEMO-B-001']);

        $this->get(route('accounts.report', 'chart-of-accounts'))
            ->assertOk()
            ->assertDontSee('Demo Seed Buyer');
    }

    public function test_party_account_codes_follow_the_configured_party_control_account(): void
    {
        ChartAccount::query()->where('party_type', 'Buyer')->update(['party_type' => null]);
        $control = ChartAccount::query()->create([
            'code' => '1180',
            'name' => 'Receivable Control',
            'category' => 'assets',
            'normal_balance' => 'debit',
            'parent_id' => ChartAccount::query()->where('code', '10000')->firstOrFail()->id,
            'party_type' => 'Buyer',
            'party_code_start' => '1181',
            'party_code_end' => '1199',
            'is_active' => true,
            'is_system' => false,
        ]);
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Configured Buyer']);

        $account = (new ChartAccountService)->ensurePartyAccount($buyer);

        $this->assertSame('1181', $account->code);
        $this->assertSame($control->id, $account->parent_id);
        $this->assertDatabaseHas('parties', [
            'id' => $buyer->id,
            'account_code' => '1181',
        ]);
    }

    public function test_party_control_account_range_is_editable_and_used_for_new_party_ledgers(): void
    {
        $control = ChartAccount::query()->where('party_type', 'Buyer')->firstOrFail();

        $this->put(route('chart-accounts.update', $control), [
            'code' => $control->code,
            'name' => $control->name,
            'category' => $control->category,
            'normal_balance' => $control->normal_balance,
            'parent_id' => $control->parent_id,
            'party_type' => 'Buyer',
            'party_code_start' => '1320',
            'party_code_end' => '1399',
            'is_active' => '1',
        ])->assertRedirect(route('accounts.report', 'chart-of-accounts'));

        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Configured Range Buyer']);
        $account = app(ChartAccountService::class)->ensurePartyAccount($buyer);

        $this->assertSame('1320', $account->code);
        $this->assertDatabaseHas('chart_accounts', [
            'id' => $control->id,
            'party_code_start' => '1320',
            'party_code_end' => '1399',
        ]);
    }

    public function test_party_control_account_ranges_cannot_overlap(): void
    {
        $brokerControl = ChartAccount::query()->where('party_type', 'Broker')->firstOrFail();

        $this->from(route('accounts.report', 'chart-of-accounts'))
            ->put(route('chart-accounts.update', $brokerControl), [
                'code' => $brokerControl->code,
                'name' => $brokerControl->name,
                'category' => $brokerControl->category,
                'normal_balance' => $brokerControl->normal_balance,
                'parent_id' => $brokerControl->parent_id,
                'party_type' => 'Broker',
                'party_code_start' => '6200',
                'party_code_end' => '6299',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('party_code_start');

        $this->assertDatabaseHas('chart_accounts', [
            'id' => $brokerControl->id,
            'party_code_start' => '5001',
            'party_code_end' => '5999',
        ]);
    }

    public function test_regular_chart_accounts_cannot_take_codes_reserved_for_party_ledgers(): void
    {
        $receivables = ChartAccount::query()->where('code', '10000')->firstOrFail();

        $this->from(route('accounts.report', 'chart-of-accounts'))
            ->post(route('chart-accounts.store'), [
                'code' => '17050',
                'name' => 'Unlinked Buyer Range Account',
                'category' => 'assets',
                'normal_balance' => 'debit',
                'parent_id' => $receivables->id,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors([
                'code' => 'This code is reserved for Buyer party ledgers.',
            ]);

        $this->assertDatabaseMissing('chart_accounts', ['code' => '17050']);
    }

    public function test_partner_leaf_accounts_must_use_the_configured_range_and_have_a_share(): void
    {
        $group = ChartAccount::query()->where('posting_role', 'partner_current_accounts')->firstOrFail();

        $this->post(route('chart-accounts.store'), [
            'code' => '22001',
            'name' => 'Configured Partner',
            'category' => 'equity',
            'normal_balance' => 'credit',
            'parent_id' => $group->id,
            'profit_share_percentage' => '100',
            'is_active' => '1',
        ])->assertRedirect(route('accounts.report', 'chart-of-accounts'));

        $this->assertDatabaseHas('chart_accounts', [
            'code' => '22001',
            'parent_id' => $group->id,
            'profit_share_percentage' => '100.00',
        ]);

        $this->from(route('accounts.report', 'chart-of-accounts'))
            ->post(route('chart-accounts.store'), [
                'code' => '3301',
                'name' => 'Out-of-range Partner',
                'category' => 'equity',
                'normal_balance' => 'credit',
                'parent_id' => $group->id,
                'profit_share_percentage' => '0',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseMissing('chart_accounts', ['code' => '3301']);
    }

    public function test_party_range_migration_reassigns_legacy_codes_without_breaking_journal_lines(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Existing Buyer']);
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Existing Supplier']);
        $broker = Party::create(['type' => 'Broker', 'name' => 'Existing Broker']);
        $legacyAccounts = [
            $buyer->id => ['1131', 'Buyer'],
            $supplier->id => ['2111', 'Supplier'],
            $broker->id => ['2151', 'Broker'],
        ];
        $legacyAccountIds = [];
        foreach ($legacyAccounts as $partyId => [$code, $type]) {
            $party = Party::query()->findOrFail($partyId);
            $control = ChartAccount::query()->where('party_type', $type)->firstOrFail();
            $account = ChartAccount::query()->create([
                'code' => $code,
                'name' => $party->name,
                'category' => $control->category,
                'normal_balance' => $control->normal_balance,
                'parent_id' => $control->id,
                'party_id' => $partyId,
                'is_active' => true,
                'is_system' => true,
            ]);
            $party->updateQuietly(['account_code' => $code]);
            $legacyAccountIds[$type] = $account->id;
        }
        $journal = JournalEntry::query()->create([
            'entry_date' => '2026-12-01',
            'description' => 'Existing buyer posting',
            'posted_at' => now(),
        ]);
        $journal->lines()->create([
            'chart_account_id' => $legacyAccountIds['Buyer'],
            'description' => 'Existing buyer line',
            'debit' => 100,
            'credit' => 0,
        ]);

        Schema::table('chart_accounts', function (Blueprint $table): void {
            $table->dropColumn(['party_code_start', 'party_code_end']);
        });
        $migration = require database_path('migrations/2026_12_21_113842_add_party_account_code_ranges_to_chart_accounts.php');
        $migration->up();

        $this->assertDatabaseHas('chart_accounts', ['id' => $legacyAccountIds['Buyer'], 'code' => '1301']);
        $this->assertDatabaseHas('chart_accounts', ['id' => $legacyAccountIds['Supplier'], 'code' => '2301']);
        $this->assertDatabaseHas('chart_accounts', ['id' => $legacyAccountIds['Broker'], 'code' => '2601']);
        $this->assertDatabaseHas('chart_accounts', [
            'id' => ChartAccount::query()->where('party_type', 'Buyer')->value('id'),
            'party_code_start' => '1301',
            'party_code_end' => '1399',
        ]);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journal->id,
            'chart_account_id' => $legacyAccountIds['Buyer'],
        ]);
    }

    public function test_every_group_sits_on_a_thousand_and_its_accounts_inside_it(): void
    {
        $blocks = app(AccountCodeBlocks::class);
        $accounts = ChartAccount::query()->with('parent')->get();

        foreach ($accounts as $account) {
            if (! $account->parent_id) {
                $this->assertSame(0, (int) $account->code % 1000, $account->code.' '.$account->name);
            } else {
                $this->assertNull($account->parent->parent_id);
                $this->assertTrue($blocks->contains($account->parent, $account->code), $account->code.' '.$account->name);
            }
            $this->assertNotEmpty($account->description, $account->code.' '.$account->name);
        }
        $groupCodes = $accounts->whereNull('parent_id')->map(fn (ChartAccount $group): int => (int) $group->code)->sort()->values();
        $this->assertSame(range(1000, $groupCodes->count() * 1000, 1000), $groupCodes->all());
        $this->assertSame(1, $accounts->where('name', 'Retained Earnings')->count());
        $this->assertSame('15001', $accounts->firstWhere('posting_role', 'sales_revenue')->code);
        $this->assertSame(['15000', '15001'], $accounts->where('category', 'revenue')->pluck('code')->sort()->values()->all());
        $this->assertSame('5000', $accounts->firstWhere('party_type', 'Broker')->code);
    }

    public function test_chart_lists_accounts_from_low_to_high(): void
    {
        $this->get(route('accounts.report', 'chart-of-accounts'))
            ->assertOk()
            ->assertSeeInOrder(['Capital A/C', 'Owner Capital', 'Long term liability', 'Cash &amp; Bank', 'Cash in Hand', 'Sales Revenue', 'Partner Current Accounts'], false);
    }

    public function test_blank_code_takes_the_next_number_of_the_parent_group(): void
    {
        $this->addAccount('Office Tea', '18000')->assertSessionHasNoErrors();
        $this->addAccount('Second Office', null)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('chart_accounts', ['name' => 'Office Tea', 'code' => '18006']);
        $this->assertDatabaseHas('chart_accounts', ['name' => 'Second Office', 'code' => '23000', 'parent_id' => null]);
    }

    public function test_code_outside_the_parent_group_is_refused(): void
    {
        $this->addAccount('Wrong Place', '18000', '8500')->assertSessionHasErrors('code');
        $this->addAccount('Hundred Group', null, '8500')->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('chart_accounts', ['code' => '8500']);
    }

    public function test_full_group_continues_in_the_thousand_after_the_whole_chart(): void
    {
        $group = ChartAccount::query()->where('code', '18000')->sole();
        $this->fillBlock($group, 18001, 18999);

        $this->addAccount('First Beyond', '18000')->assertSessionHasNoErrors();
        $this->addAccount('Second Beyond', '18000')->assertSessionHasNoErrors();
        $this->addAccount('New Group', null)->assertSessionHasNoErrors();
        $this->addAccount('Group Inside Continued Block', null, '23000')->assertSessionHasErrors('code');

        $this->assertDatabaseHas('chart_accounts', ['name' => 'First Beyond', 'code' => '23001', 'parent_id' => $group->id]);
        $this->assertDatabaseHas('chart_accounts', ['name' => 'Second Beyond', 'code' => '23002', 'parent_id' => $group->id]);
        $this->assertDatabaseHas('chart_accounts', ['name' => 'New Group', 'code' => '24000']);
        $this->get(route('accounts.report', 'chart-of-accounts'))->assertOk()->assertSee('Continued from 18000');
    }

    public function test_full_party_groups_offer_their_own_new_blocks_and_stay_usable(): void
    {
        $this->fillBlock(ChartAccount::query()->where('party_type', 'Supplier')->sole(), 6001, 6999);
        $this->fillBlock(ChartAccount::query()->where('party_type', 'Buyer')->sole(), 17001, 17999);
        $service = app(ChartAccountService::class);

        $codes = $service->availablePartyCodes();
        $this->assertSame('23001', $codes['Supplier'][0]);
        $this->assertSame('24001', $codes['Buyer'][0]);

        $this->post(route('parties.store'), ['name' => 'Thousandth Buyer', 'account_code' => '24001'])->assertSessionHasNoErrors();
        $this->post(route('parties.store'), ['name' => 'Next Buyer', 'account_code' => '24002'])->assertSessionHasNoErrors();

        $buyer = Party::query()->where('name', 'Thousandth Buyer')->sole();
        $this->assertSame('Buyer', $buyer->type);
        $this->assertSame('Buyer', ChartAccount::query()->where('party_id', $buyer->id)->sole()->parent->party_type);
        $this->assertTrue($service->activePartyQuery()->whereKey($buyer->id)->exists());
        $this->assertSame('24001', $service->activePartyAccount($buyer)->code);
    }

    public function test_group_with_posted_entries_cannot_become_a_parent(): void
    {
        $group = ChartAccount::query()->where('code', '16000')->sole();
        $journal = JournalEntry::query()->create(['entry_date' => '2026-12-01', 'description' => 'Direct entry', 'posted_at' => now()]);
        $journal->lines()->create(['chart_account_id' => $group->id, 'description' => 'Line', 'debit' => 10, 'credit' => 0]);

        $this->addAccount('Child', '16000')->assertSessionHasErrors('parent_id');
    }

    private function addAccount(string $name, ?string $parentCode, ?string $code = null): TestResponse
    {
        $parent = $parentCode ? ChartAccount::query()->where('code', $parentCode)->sole() : null;

        return $this->post(route('chart-accounts.store'), [
            'code' => $code,
            'name' => $name,
            'category' => $parent->category ?? 'operating_expenses',
            'normal_balance' => $parent->normal_balance ?? 'debit',
            'parent_id' => $parent?->id,
            'is_active' => '1',
        ]);
    }

    private function fillBlock(ChartAccount $group, int $from, int $to): void
    {
        $used = ChartAccount::query()->pluck('code');
        $rows = collect(range($from, $to))->map(fn (int $code): string => (string) $code)->diff($used)->map(fn (string $code): array => [
            'code' => $code,
            'name' => 'Filler '.$code,
            'category' => $group->category,
            'normal_balance' => $group->normal_balance,
            'parent_id' => $group->id,
            'is_active' => true,
        ]);
        $rows->chunk(200)->each(fn ($chunk) => DB::table('chart_accounts')->insert($chunk->values()->all()));
    }
}
