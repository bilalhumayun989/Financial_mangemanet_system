<?php

namespace Tests\Feature\Http\Controllers;

use App\Accounting\ChartAccountService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_posting_a_cash_receipt_creates_a_balanced_party_journal_and_unposting_removes_it(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Cash Receipt Buyer']);
        $entry = BusinessEntry::create([
            'page' => 'cash-receipt',
            'entry_date' => '2026-12-01',
            'party_id' => $buyer->id,
            'description' => 'Cash received',
            'payment_method' => 'Cash',
            'amount' => 125,
        ]);
        $cashAccount = ChartAccount::query()->where('posting_role', 'cash_in_hand')->firstOrFail();

        $this->post(route('reports.day-book.toggle-posted', $entry))->assertRedirect();

        $journal = $entry->fresh()->journalEntry()->with('lines.chartAccount')->firstOrFail();
        $debit = $journal->lines->firstWhere('chart_account_id', $cashAccount->id);
        $partyAccount = ChartAccount::query()->where('party_id', $buyer->id)->firstOrFail();
        $credit = $journal->lines->firstWhere('chart_account_id', $partyAccount->id);

        $this->assertSame('125.00', $debit->debit);
        $this->assertSame('0.00', $debit->credit);
        $this->assertSame('0.00', $credit->debit);
        $this->assertSame('125.00', $credit->credit);
        $this->assertDatabaseCount('journal_entries', 1);

        $this->post(route('reports.day-book.toggle-posted', $entry->fresh()))->assertRedirect();

        $this->assertDatabaseHas('business_entries', ['id' => $entry->id, 'posted' => false]);
        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $entry->id]);
    }

    public function test_cash_payment_without_a_method_is_not_assumed_to_be_cash(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Payment Method Supplier']);
        $entry = BusinessEntry::create([
            'page' => 'cash-payment',
            'entry_date' => '2026-12-01',
            'party_id' => $supplier->id,
            'description' => 'Legacy payment with unknown method',
            'amount' => 80,
        ]);

        $this->from(route('accounts.report', 'day-book'))
            ->post(route('reports.day-book.toggle-posted', $entry))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseHas('business_entries', ['id' => $entry->id, 'posted' => false]);
        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $entry->id]);
    }

    public function test_inactive_party_ledger_cannot_be_posted_to(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Inactive Ledger Buyer']);
        $account = app(ChartAccountService::class)->ensurePartyAccount($buyer);
        $account->update(['is_active' => false]);
        $entry = BusinessEntry::create([
            'page' => 'cash-receipt',
            'entry_date' => '2026-12-01',
            'party_id' => $buyer->id,
            'description' => 'Receipt to inactive account',
            'payment_method' => 'Cash',
            'amount' => 100,
        ]);

        $this->from(route('accounts.report', 'day-book'))
            ->post(route('reports.day-book.toggle-posted', $entry))
            ->assertSessionHasErrors([
                'party_id' => 'The selected party account is inactive or is not a posting-level account.',
            ]);

        $this->assertDatabaseHas('business_entries', ['id' => $entry->id, 'posted' => false]);
        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $entry->id]);
    }

    public function test_party_control_account_cannot_be_used_for_direct_journal_posting(): void
    {
        $control = ChartAccount::query()->where('party_type', 'Buyer')->firstOrFail();
        $cashAccount = ChartAccount::query()->where('posting_role', 'cash_in_hand')->firstOrFail();
        $entry = BusinessEntry::create([
            'page' => 'journal-voucher',
            'entry_date' => '2026-12-01',
            'description' => 'Invalid control account journal',
            'amount' => 100,
            'debit_account_id' => $control->id,
            'credit_account_id' => $cashAccount->id,
        ]);

        $this->from(route('accounts.report', 'day-book'))
            ->post(route('reports.day-book.toggle-posted', $entry))
            ->assertSessionHasErrors([
                'debit_account_id' => 'Party control accounts cannot receive direct postings.',
            ]);

        $this->assertDatabaseHas('business_entries', ['id' => $entry->id, 'posted' => false]);
        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $entry->id]);
    }

    public function test_completed_sale_posts_revenue_cost_of_goods_and_brokerage_once(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Yarn Buyer']);
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Yarn Supplier']);
        $broker = Party::create(['type' => 'Broker', 'name' => 'Yarn Broker']);
        $purchase = BusinessEntry::create([
            'page' => 'purchase-voucher',
            'entry_date' => '2026-12-01',
            'party_id' => $supplier->id,
            'description' => 'Cotton stock receipt',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 10,
            'unit_price' => 100,
            'amount' => 1000,
        ]);
        $this->post(route('reports.day-book.toggle-posted', $purchase))->assertRedirect();

        BusinessEntry::create([
            'page' => 'sale-contract',
            'entry_date' => '2026-12-01',
            'contract_number' => 'SC-ACCOUNTING-01',
            'party_id' => $buyer->id,
            'broker_id' => $broker->id,
            'description' => 'Cotton sale',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 5,
            'unit_price' => 300,
            'amount' => 1500,
            'brokerage' => 2,
        ]);
        BusinessEntry::create([
            'page' => 'sale-voucher',
            'entry_date' => '2026-12-02',
            'party_id' => $buyer->id,
            'contract_number' => 'SC-ACCOUNTING-01',
            'delivery_order_number' => 'DO-PENDING-01',
            'description' => 'Unconfirmed delivery must not reduce posted stock',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 10,
            'unit_price' => 300,
            'amount' => 3000,
            'lifted' => true,
            'posted' => false,
        ]);
        $sale = BusinessEntry::create([
            'page' => 'sale-voucher',
            'entry_date' => '2026-12-02',
            'party_id' => $buyer->id,
            'contract_number' => 'SC-ACCOUNTING-01',
            'delivery_order_number' => 'DO-ACCOUNTING-01',
            'description' => 'Cotton delivery',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 5,
            'unit_price' => 300,
            'amount' => 1500,
            'posted' => true,
            'confirmed_at' => '2026-12-02 09:00:00',
        ]);

        $this->post(route('reports.day-book.complete', $sale))->assertRedirect();

        $journal = $sale->fresh()->journalEntry()->with('lines.chartAccount')->firstOrFail();
        $debitTotal = (float) $journal->lines->sum('debit');
        $creditTotal = (float) $journal->lines->sum('credit');
        $accountIds = $journal->lines->pluck('chart_account_id')->all();
        $expectedAccountIds = [
            ChartAccount::query()->where('party_id', $buyer->id)->value('id'),
            ChartAccount::query()->where('party_id', $broker->id)->value('id'),
            ...collect(['sales_revenue', 'cost_of_goods_sold', 'inventory', 'brokerage_expense'])
                ->map(fn (string $role) => ChartAccount::query()->where('posting_role', $role)->value('id'))
                ->all(),
        ];

        $this->assertSame(2010.0, $debitTotal);
        $this->assertSame($debitTotal, $creditTotal);
        $this->assertCount(6, $journal->lines);
        foreach ($expectedAccountIds as $accountId) {
            $this->assertNotNull($accountId);
            $this->assertContains($accountId, $accountIds);
        }

        $this->post(route('reports.day-book.complete', $sale->fresh()))->assertRedirect();

        $this->assertDatabaseCount('journal_entries', 2);
        $this->assertDatabaseCount('journal_lines', 8);

        $period = ['from' => '2026-12-01', 'to' => '2026-12-02'];
        $this->get(route('accounts.report', ['report' => 'income-statement', ...$period]))
            ->assertOk()
            ->assertSee('Sales Revenue')
            ->assertSee('1,500.00')
            ->assertSee('Cost of Goods Sold')
            ->assertSee('500.00')
            ->assertSee('990.00');

        $this->get(route('accounts.report', ['report' => 'trial-balance', ...$period]))
            ->assertOk()
            ->assertSee('2,510.00');

        $this->get(route('accounts.report', ['report' => 'balance-sheet', ...$period]))
            ->assertOk()
            ->assertSee('2,000.00')
            ->assertSee('1,010.00')
            ->assertSee('990.00');
    }

    public function test_selected_ledger_combines_main_and_broker_commission_accounts(): void
    {
        $mainParty = Party::create([
            'type' => 'Buyer',
            'name' => 'Hassan',
            'account_code' => 'BUY-01',
            'opening_balance' => 100,
        ]);
        $brokerAccount = $mainParty->brokerAccount()->create([
            'type' => 'Broker',
            'name' => 'Hassan',
            'opening_balance' => 10,
        ]);
        BusinessEntry::create([
            'page' => 'sale-voucher',
            'entry_date' => '2026-12-01',
            'party_id' => $mainParty->id,
            'description' => 'Main account sale',
            'amount' => 200,
            'confirmed_at' => '2026-12-01 09:00:00',
        ]);
        BusinessEntry::create([
            'page' => 'cash-receipt',
            'entry_date' => '2026-12-02',
            'party_id' => $mainParty->id,
            'description' => 'Main account receipt',
            'amount' => 50,
        ]);
        BusinessEntry::create([
            'page' => 'cash-payment',
            'entry_date' => '2026-12-03',
            'party_id' => $brokerAccount->id,
            'description' => 'Broker commission payment',
            'amount' => 20,
        ]);

        $response = $this->get(route('accounts.report', [
            'report' => 'selected-ledger',
            'party_id' => $mainParty->id,
            'from' => '2026-12-01',
            'to' => '2026-12-31',
            'preview' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('Combined view includes broker commission A/C '.$brokerAccount->id);
        $response->assertSee('Main ledger');
        $response->assertSee('Broker commission');
        $response->assertSee('280.00 Dr');
        $response->assertSee('Main account sale');
        $response->assertSee('Broker commission payment');
    }
}
