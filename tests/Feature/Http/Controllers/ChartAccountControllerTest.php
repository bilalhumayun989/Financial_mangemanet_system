<?php

namespace Tests\Feature\Http\Controllers;

use App\Accounting\ChartAccountService;
use App\Models\ChartAccount;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChartAccountControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_chart_of_accounts_renders_four_digit_hierarchy_and_all_categories(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Visible Buyer']);
        app(ChartAccountService::class)->ensurePartyAccount($buyer);

        $response = $this->get(route('accounts.report', 'chart-of-accounts'));

        $response->assertOk()
            ->assertSee('Chart Of A/C')
            ->assertSee('1000')
            ->assertSee('9000')
            ->assertSee('Taxes and Statutory Accounts A/C')
            ->assertSee('BUYER A/C')
            ->assertSee('Visible Buyer')
            ->assertSee('Accounts Receivable')
            ->assertSee('Add / Edit Accounts')
            ->assertSee('Add Account');
    }

    public function test_valid_leaf_account_is_created_under_a_parent_with_a_unique_posting_role(): void
    {
        ChartAccount::query()->where('posting_role', 'other_income')->update(['posting_role' => null]);
        $parent = ChartAccount::query()->where('code', '7100')->firstOrFail();

        $response = $this->post(route('chart-accounts.store'), [
            'code' => '7120',
            'name' => 'Freight Recovery Income',
            'category' => 'other_income',
            'parent_id' => $parent->id,
            'normal_balance' => 'credit',
            'posting_role' => 'other_income',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('accounts.report', 'chart-of-accounts'));
        $this->assertDatabaseHas('chart_accounts', [
            'code' => '7120',
            'name' => 'Freight Recovery Income',
            'category' => 'other_income',
            'parent_id' => $parent->id,
            'posting_role' => 'other_income',
            'is_active' => true,
        ]);
    }

    public function test_account_creation_rejects_non_four_digit_codes_and_wrong_category_prefixes(): void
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
                'code' => '4131',
                'name' => 'Wrong Category',
                'category' => 'assets',
                'normal_balance' => 'debit',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseMissing('chart_accounts', ['code' => '4131']);
    }

    public function test_parent_accounts_cannot_be_assigned_posting_roles(): void
    {
        $parent = ChartAccount::query()->where('code', '4100')->firstOrFail();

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
            'parent_id' => ChartAccount::query()->where('code', '1100')->firstOrFail()->id,
            'party_type' => 'Buyer',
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
}
