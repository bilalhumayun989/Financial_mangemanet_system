<?php

namespace Tests\Feature;

use App\Accounting\JournalPostingService;
use App\Accounting\YearEndProfitDistributionService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\YearEndClose;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class YearEndProfitDistributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_closes_a_profitable_period_and_persists_the_statements(): void
    {
        $period = ['from' => '2026-01-01', 'to' => '2026-12-31'];
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 10], ['code' => '22002', 'name' => 'Partner B', 'share' => 0]]);
        $this->addJournal('cash_in_hand', 'sales_revenue', 200);
        $this->addJournal('cost_of_goods_sold', 'inventory', 50);
        $this->addJournal('operating_expenses', 'cash_in_hand', 30);
        $this->addJournal('cash_in_hand', 'other_income', 10);
        $this->addJournal('other_expenses', 'cash_in_hand', 5);
        $this->addJournal('home_expenses', 'cash_in_hand', 15);

        $this->post(route('year-end.close'), $period)->assertRedirect();

        $close = YearEndClose::query()->sole();
        $this->assertSame('closed', $close->status);
        $this->assertEquals(125, $close->summary['results']['net_business_profit']);
        $this->assertEquals(110, $close->summary['results']['distributable_result']);
        $this->assertEquals(99, $close->summary['results']['retained_earnings']);
        $this->assertEquals(90.0, $close->summary['results']['company_owner']['percentage']);
        $this->assertEquals(99.0, $close->summary['results']['company_owner']['amount']);
        $closeJournal = JournalEntry::query()->with('lines')->findOrFail($close->close_journal_entry_id);
        $retainedEarnings = ChartAccount::query()->where('posting_role', 'retained_earnings')->sole();
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $closeJournal->id,
            'chart_account_id' => $retainedEarnings->id,
            'debit' => 0,
            'credit' => 99,
        ]);
        $this->assertEquals($closeJournal->lines->sum('debit'), $closeJournal->lines->sum('credit'));
        $this->assertEquals(110, $close->summary['statements']['balance_sheet_totals']['assets']);
        $this->assertEquals(110, $close->summary['statements']['balance_sheet_totals']['liabilities_and_equity']);

        $this->get(route('year-end.index', [...$period, 'statement' => 'profit-loss']))
            ->assertOk()
            ->assertSee('id="profit-loss-account"', false)
            ->assertSeeInOrder(['Interest and Bank Charges', '· Business Expense'])
            ->assertDontSee('id="trading-account"', false)
            ->assertDontSee('id="partners-distribution"', false);

        $this->get(route('year-end.index', [...$period, 'statement' => 'partners-distribution']))
            ->assertOk()
            ->assertSee('Partner A')
            ->assertSee('Company / Owner')
            ->assertSee('110.00');
    }

    public function test_year_end_report_url_defaults_to_only_the_profit_and_loss_statement(): void
    {
        $this->get(route('year-end.index'))
            ->assertOk()
            ->assertSee('id="profit-loss-account"', false)
            ->assertDontSee('id="trading-account"', false)
            ->assertDontSee('id="partners-distribution"', false)
            ->assertDontSee('aria-label="Period summary"', false);
    }

    public function test_it_allocates_a_loss_using_the_configured_shares(): void
    {
        $period = ['from' => '2026-01-01', 'to' => '2026-12-31'];
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 40], ['code' => '22002', 'name' => 'Partner B', 'share' => 30]]);
        $this->addJournal('cash_in_hand', 'sales_revenue', 100);
        $this->addJournal('cost_of_goods_sold', 'inventory', 50);
        $this->addJournal('operating_expenses', 'cash_in_hand', 80);
        $this->addJournal('home_expenses', 'cash_in_hand', 10);

        $preview = app(YearEndProfitDistributionService::class)->preview(
            Carbon::parse($period['from']),
            Carbon::parse($period['to']),
        );

        $this->assertSame('LOSS', $preview['summary']['result_label']);
        $this->assertEquals(-30, $preview['summary']['net_business_profit']);
        $this->assertEquals(-40, $preview['summary']['distributable_result']);
        $this->assertSame(16.0, $preview['summary']['partners'][0]['amount']);
        $this->assertSame(12.0, $preview['summary']['partners'][1]['amount']);
        $this->assertSame(12.0, $preview['summary']['company_owner']['amount']);

        $this->post(route('year-end.close'), $period)->assertRedirect();

        $close = YearEndClose::query()->sole();
        $retainedEarnings = ChartAccount::query()->where('posting_role', 'retained_earnings')->sole();
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $close->close_journal_entry_id,
            'chart_account_id' => $retainedEarnings->id,
            'debit' => 12,
            'credit' => 0,
        ]);
    }

    public function test_it_rejects_close_when_partner_shares_exceed_one_hundred_percent(): void
    {
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 60], ['code' => '22002', 'name' => 'Partner B', 'share' => 50]]);

        $this->post(route('year-end.close'), ['from' => '2026-01-01', 'to' => '2026-12-31'])
            ->assertSessionHasErrors('period');

        $this->assertDatabaseCount('year_end_closes', 0);
    }

    public function test_it_closes_when_partner_shares_leave_a_remainder_for_the_owner(): void
    {
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 60], ['code' => '22002', 'name' => 'Partner B', 'share' => 40]]);

        $this->post(route('year-end.close'), ['from' => '2026-01-01', 'to' => '2026-12-31'])
            ->assertRedirect();

        $this->assertDatabaseCount('year_end_closes', 1);
    }

    public function test_it_allocates_a_fixed_partner_amount_and_retains_the_remainder_for_the_owner(): void
    {
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'fixed_amount' => 25]]);
        $this->addJournal('cash_in_hand', 'sales_revenue', 100);
        $this->addJournal('cost_of_goods_sold', 'inventory', 10);

        $preview = app(YearEndProfitDistributionService::class)->preview(
            Carbon::parse('2026-01-01'),
            Carbon::parse('2026-12-31'),
        );

        $this->assertEquals(25, $preview['summary']['partners'][0]['amount']);
        $this->assertEquals(65, $preview['summary']['company_owner']['amount']);
        $this->assertSame('Fixed amount', $preview['summary']['partners'][0]['share_label']);
    }

    public function test_year_end_statement_links_render_only_the_selected_report(): void
    {
        $statementSections = [
            'trading' => 'trading-account',
            'profit-loss' => 'profit-loss-account',
            'business-expenses' => 'business-expenses',
            'home-expenses' => 'home-expense-statement',
            'partners-distribution' => 'partners-distribution',
            'balance-sheet' => 'balance-sheet',
        ];

        foreach ($statementSections as $statement => $sectionId) {
            $response = $this->get(route('year-end.index', ['statement' => $statement]));

            $response->assertOk()
                ->assertSee('id="'.$sectionId.'"', false);
            foreach ($statementSections as $otherSectionId) {
                if ($otherSectionId !== $sectionId) {
                    $response->assertDontSee('id="'.$otherSectionId.'"', false);
                }
            }
        }
    }

    public function test_reopening_creates_audited_reversal_and_unlocks_the_period(): void
    {
        $period = ['from' => '2026-01-01', 'to' => '2026-12-31'];
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 100]]);
        $this->addJournal('cash_in_hand', 'sales_revenue', 200);
        $this->addJournal('cost_of_goods_sold', 'inventory', 50);
        $this->post(route('year-end.close'), $period)->assertRedirect();

        $close = YearEndClose::query()->sole();
        $this->post(route('year-end.reopen', $close), ['reason' => 'Correct the period'])
            ->assertRedirect();

        $close->refresh();
        $this->assertSame('reopened', $close->status);
        $this->assertSame('Correct the period', $close->reopen_reason);
        $this->assertNotNull($close->reversal_journal_entry_id);
        $this->assertDatabaseHas('journal_entries', ['id' => $close->reversal_journal_entry_id]);
        $closeJournal = JournalEntry::query()->with('lines')->findOrFail($close->close_journal_entry_id);
        $reversalJournal = JournalEntry::query()->with('lines')->findOrFail($close->reversal_journal_entry_id);
        $this->assertEquals($closeJournal->lines->sum('debit'), $reversalJournal->lines->sum('credit'));
        $this->assertEquals($closeJournal->lines->sum('credit'), $reversalJournal->lines->sum('debit'));
        $this->assertSame(0, YearEndClose::query()
            ->where('status', 'closed')
            ->whereDate('from_date', '<=', '2026-06-01')
            ->whereDate('to_date', '>=', '2026-06-01')
            ->count());
    }

    public function test_deleting_a_transaction_inside_a_closed_period_is_rejected(): void
    {
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 100]]);
        $entry = BusinessEntry::query()->create([
            'page' => 'cash-detail',
            'entry_date' => '2026-06-16',
            'entry_type' => 'income',
            'description' => 'Posted before close',
            'amount' => 25,
            'posted' => true,
        ]);
        app(JournalPostingService::class)->sync($entry);
        $this->post(route('year-end.close'), ['from' => '2026-01-01', 'to' => '2026-12-31'])->assertRedirect();

        $this->from(route('business.page', 'cash-detail'))
            ->delete(route('business.destroy', ['page' => 'cash-detail', 'entry' => $entry]))
            ->assertSessionHasErrors('entry_date');

        $this->assertDatabaseHas('business_entries', ['id' => $entry->id]);
    }

    public function test_posting_a_transaction_inside_a_closed_period_is_rejected(): void
    {
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 100]]);
        $this->addJournal('cash_in_hand', 'sales_revenue', 200);
        $this->post(route('year-end.close'), ['from' => '2026-01-01', 'to' => '2026-12-31'])->assertRedirect();
        $entry = BusinessEntry::query()->create([
            'page' => 'cash-detail',
            'entry_date' => '2026-06-16',
            'entry_type' => 'income',
            'description' => 'Attempted backdated entry',
            'amount' => 25,
        ]);

        $this->from(route('accounts.report', 'day-book'))
            ->post(route('reports.day-book.toggle-posted', $entry))
            ->assertSessionHasErrors('entry_date');

        $this->assertDatabaseHas('business_entries', ['id' => $entry->id, 'posted' => false]);
        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $entry->id]);
    }

    private function createPartners(array $partners): void
    {
        $parent = ChartAccount::query()->where('posting_role', 'partner_current_accounts')->sole();

        foreach ($partners as $partner) {
            ChartAccount::query()->create([
                'code' => $partner['code'],
                'name' => $partner['name'],
                'category' => 'equity',
                'normal_balance' => 'credit',
                'parent_id' => $parent->id,
                'is_active' => true,
                'is_system' => false,
                'profit_share_percentage' => $partner['share'] ?? null,
                'fixed_distribution_amount' => $partner['fixed_amount'] ?? null,
            ]);
        }
    }

    public function test_leaf_accounts_added_under_the_home_expense_group_are_deducted_before_distribution(): void
    {
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 50]]);
        $homeRoleAccount = ChartAccount::query()->where('posting_role', 'home_expenses')->sole();
        $homeElectricity = ChartAccount::query()->create([
            'code' => '13901',
            'name' => 'Home Electricity',
            'category' => 'equity',
            'normal_balance' => 'debit',
            'parent_id' => $homeRoleAccount->parent_id,
            'is_active' => true,
            'is_system' => false,
        ]);
        $this->addJournal('cash_in_hand', 'sales_revenue', 200);
        $this->addJournal('home_expenses', 'cash_in_hand', 30);
        $this->addJournalToAccounts($homeElectricity, ChartAccount::query()->where('posting_role', 'cash_in_hand')->sole(), 20);

        $preview = app(YearEndProfitDistributionService::class)->preview(Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31'));

        $this->assertEquals(50, $preview['summary']['home_expenses']);
        $this->assertEquals(150, $preview['summary']['distributable_result']);
        $this->assertContains('Home Electricity', array_column($preview['statements']['home_expense']['rows'], 'name'));
        $this->assertEquals(75, $preview['summary']['partners'][0]['amount']);
    }

    public function test_balance_sheet_balances_with_earlier_unclosed_profit_and_tax_accounts(): void
    {
        $this->createPartners([['code' => '22001', 'name' => 'Partner A', 'share' => 50]]);
        $this->addJournal('cash_in_hand', 'sales_revenue', 100, '2026-01-10');
        $this->addJournal('cash_in_hand', 'output_tax', 40, '2026-01-10');
        $this->addJournal('cash_in_hand', 'sales_revenue', 60);

        $preview = app(YearEndProfitDistributionService::class)->preview(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'));
        $totals = $preview['statements']['balance_sheet_totals'];

        $this->assertEquals(200, $totals['assets']);
        $this->assertEquals(40, $totals['liabilities']);
        $this->assertEquals(200, $totals['liabilities_and_equity']);
        $this->assertContains('Unclosed profit / loss from earlier periods', array_column($preview['statements']['balance_sheet'], 'name'));
    }

    public function test_reversed_period_dates_redirect_with_an_error(): void
    {
        $this->get(route('year-end.index', ['from' => '2026-12-31', 'to' => '2026-01-01']))
            ->assertRedirect()
            ->assertSessionHasErrors('from');
    }

    public function test_fixed_amount_partner_closing_line_uses_fixed_amount_label(): void
    {
        $this->createPartners([
            ['code' => '22001', 'name' => 'Fixed Partner', 'fixed_amount' => 40],
            ['code' => '22002', 'name' => 'Share Partner', 'share' => 50],
        ]);
        $this->addJournal('cash_in_hand', 'sales_revenue', 100);

        $close = app(YearEndProfitDistributionService::class)->close(Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31'));
        $fixedPartner = ChartAccount::query()->where('code', '22001')->sole();

        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $close->close_journal_entry_id,
            'chart_account_id' => $fixedPartner->id,
            'description' => 'Partner profit share · Fixed amount',
            'credit' => 40,
        ]);
    }

    private function addJournalToAccounts(ChartAccount $debitAccount, ChartAccount $creditAccount, float $amount, string $date = '2026-06-15'): void
    {
        $journal = JournalEntry::query()->create([
            'entry_date' => $date,
            'description' => 'Year-end test transaction',
            'posted_at' => now(),
        ]);

        $journal->lines()->createMany([
            ['chart_account_id' => $debitAccount->id, 'debit' => $amount, 'credit' => 0],
            ['chart_account_id' => $creditAccount->id, 'debit' => 0, 'credit' => $amount],
        ]);
    }

    private function addJournal(string $debitRole, string $creditRole, float $amount, string $date = '2026-06-15'): void
    {
        $debitAccount = ChartAccount::query()->where('posting_role', $debitRole)->sole();
        $creditAccount = ChartAccount::query()->where('posting_role', $creditRole)->sole();
        $journal = JournalEntry::query()->create([
            'entry_date' => $date,
            'description' => 'Year-end test transaction',
            'posted_at' => now(),
        ]);

        $journal->lines()->createMany([
            ['journal_entry_id' => $journal->id, 'chart_account_id' => $debitAccount->id, 'debit' => $amount, 'credit' => 0],
            ['journal_entry_id' => $journal->id, 'chart_account_id' => $creditAccount->id, 'debit' => 0, 'credit' => $amount],
        ]);
    }
}
