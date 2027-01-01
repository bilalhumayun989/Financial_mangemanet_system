<?php

namespace Tests\Feature\Http\Controllers;

use App\Accounting\ChartAccountService;
use App\Accounting\JournalPostingService;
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

    public function test_selected_ledger_combines_main_and_brokerage_accounts_from_posted_journals(): void
    {
        $this->travelTo('2026-12-31 09:00:00');
        $this->post(route('parties.store'), ['name' => 'Hassan', 'account_code' => '17001', 'opening_balance' => '100', 'set_as_broker' => '1'])->assertRedirect();
        $mainParty = Party::query()->where('name', 'Hassan')->sole();
        $brokerAccount = $mainParty->brokerAccount;
        $sale = BusinessEntry::create([
            'page' => 'sale-voucher',
            'entry_date' => '2026-12-01',
            'voucher_number' => 'SV-LEDGER',
            'party_id' => $mainParty->id,
            'description' => 'Main account sale',
            'amount' => 200,
            'posted' => true,
            'confirmed_at' => '2026-12-01 09:00:00',
        ]);
        app(JournalPostingService::class)->sync($sale);
        $receipt = BusinessEntry::create([
            'page' => 'cash-receipt',
            'entry_date' => '2026-12-02',
            'party_id' => $mainParty->id,
            'description' => 'Main account receipt',
            'payment_method' => 'Cash',
            'amount' => 50,
        ]);
        $this->post(route('reports.day-book.toggle-posted', $receipt))->assertRedirect();
        $payment = BusinessEntry::create([
            'page' => 'cash-payment',
            'entry_date' => '2026-12-03',
            'party_id' => $brokerAccount->id,
            'description' => 'Brokerage payment to Hassan',
            'payment_method' => 'Cash',
            'amount' => 20,
        ]);
        $this->post(route('reports.day-book.toggle-posted', $payment))->assertRedirect();
        BusinessEntry::create([
            'page' => 'cash-receipt',
            'entry_date' => '2026-12-04',
            'party_id' => $mainParty->id,
            'description' => 'Unposted receipt',
            'payment_method' => 'Cash',
            'amount' => 999,
        ]);

        $response = $this->get(route('accounts.report', [
            'report' => 'selected-ledger',
            'party_id' => $mainParty->id,
            'from' => '2026-12-01',
            'to' => '2026-12-31',
            'preview' => 1,
        ]));

        $response->assertOk()
            ->assertSeeText('Combined view includes brokerage A/C 20001 (B.Hassan)')
            ->assertSee('Main A/C 17001')
            ->assertSee('Brokerage A/C 20001')
            ->assertSee('100.00 Dr')
            ->assertSee('270.00 Dr')
            ->assertSee('Main account sale')
            ->assertSee('Brokerage payment to Hassan')
            ->assertDontSee('Unposted receipt');

        $this->get(route('accounts.report', ['report' => 'trial-balance', 'party_id' => $mainParty->id]))
            ->assertOk()
            ->assertSee('Showing Hassan only')
            ->assertSee('B.Hassan')
            ->assertSee('Rs 270.00 Dr')
            ->assertViewHas('rows', fn ($rows): bool => $rows->where('is_header', false)->pluck('party.name')->sort()->values()->all() === ['B.Hassan', 'Hassan']);
    }

    public function test_trial_balance_lists_accounts_under_their_headers_and_filters_by_account_or_header(): void
    {
        $account = fn (string $name): ChartAccount => ChartAccount::where('name', $name)->sole();
        foreach (['Rent and Utilities' => 300, 'Freight and Delivery' => 50] as $name => $amount) {
            $this->post(route('business.store', 'cash-payment'), ['entry_date' => '2026-12-05', 'party_id' => 'account-'.$account($name)->id, 'lines' => [['payment_method' => 'Cash', 'amount' => $amount]]])->assertSessionHasNoErrors();
        }
        BusinessEntry::all()->each(fn (BusinessEntry $entry) => $this->post(route('reports.day-book.toggle-posted', $entry))->assertSessionHasNoErrors());
        [$header, $rent] = [$account('Administrative Exp Office'), $account('Rent and Utilities')];
        $rent->update(['name' => 'Rent Group']);
        ChartAccount::create([...$rent->only(['category', 'normal_balance']), 'code' => '18950', 'name' => 'Shop Rent', 'parent_id' => $rent->id, 'is_active' => true]);
        $trial = fn (?string $picked = null) => $this->get(route('accounts.report', array_filter(['report' => 'trial-balance', 'party_id' => $picked, 'to' => '2026-12-31'])))->assertOk();
        $rows = fn ($response) => $response->viewData('rows');

        // Every account comes after its own header, and a header inside a header is one step deeper.
        $all = $rows($trial()->assertSee($header->code.' · Administrative Exp Office · Header')->assertSee('· under Administrative Exp Office'));
        $seen = [];
        foreach ($all as $row) {
            $this->assertTrue($row->parent_id === null || isset($seen[$row->parent_id]), "{$row->name} has no header above it.");
            $seen[$row->id] = true;
        }
        $this->assertSame([0, 1, 2], [$all->firstWhere('id', $header->id)->depth, $all->firstWhere('id', $rent->id)->depth, $all->firstWhere('name', 'Shop Rent')->depth]);

        // A header shows itself and everything under it, with its own totals.
        $group = $trial('account-'.$header->id)->assertSee('Showing '.$header->code)->assertSee('account_id='.$header->id, false);
        $this->assertSame($header->id, $rows($group)->first()->id);
        $this->assertTrue($rows($group)->contains('name', 'Shop Rent'));
        $this->assertFalse($rows($group)->contains('name', 'Cash in Hand'));
        $this->assertSame(50.0, $group->viewData('totals')['debit']);

        // One account shows only itself under its header.
        $cash = $trial('account-'.$account('Cash in Hand')->id)->assertSee('Rs 350.00 Cr');
        $this->assertSame(['Cash & Bank', 'Cash in Hand'], $rows($cash)->pluck('name')->all());
    }

    public function test_brokerage_commission_reaches_the_brokerage_ledger_and_trial_balance(): void
    {
        $this->post(route('parties.store'), ['name' => 'Ali', 'account_code' => '6001'])->assertRedirect();
        $this->post(route('parties.store'), ['name' => 'b.ali'])->assertSessionHasNoErrors();
        $brokerage = Party::query()->where('name', 'B.Ali')->sole();
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Commission Buyer']);
        $purchase = BusinessEntry::create([
            'page' => 'purchase-voucher',
            'entry_date' => '2026-12-01',
            'party_id' => Party::query()->where('name', 'Ali')->value('id'),
            'description' => 'Stock in',
            'yarn_type' => 'Cotton 20s',
            'quantity' => 10,
            'unit_price' => 100,
            'amount' => 1000,
        ]);
        $this->post(route('reports.day-book.toggle-posted', $purchase))->assertRedirect();
        BusinessEntry::create([
            'page' => 'sale-contract',
            'entry_date' => '2026-12-01',
            'contract_number' => 'SC-COMMISSION',
            'party_id' => $buyer->id,
            'broker_id' => $brokerage->id,
            'description' => 'Commission contract',
            'yarn_type' => 'Cotton 20s',
            'quantity' => 10,
            'unit_price' => 200,
            'amount' => 2000,
            'brokerage' => 5,
        ]);
        $sale = BusinessEntry::create([
            'page' => 'sale-voucher',
            'entry_date' => '2026-12-02',
            'voucher_number' => 'SV-COMMISSION',
            'party_id' => $buyer->id,
            'contract_number' => 'SC-COMMISSION',
            'description' => 'Commission sale',
            'yarn_type' => 'Cotton 20s',
            'quantity' => 4,
            'unit_price' => 200,
            'amount' => 800,
            'posted' => true,
            'confirmed_at' => '2026-12-02 09:00:00',
        ]);
        $this->post(route('reports.day-book.complete', $sale))->assertRedirect();

        $this->get(route('accounts.report', ['report' => 'selected-ledger', 'party_id' => $brokerage->id, 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertOk()
            ->assertSee('Brokerage commission payable')
            ->assertSee('SV-COMMISSION')
            ->assertSee('20.00 Cr');

        $this->get(route('accounts.report', ['report' => 'trial-balance', 'party_id' => $brokerage->id]))
            ->assertOk()
            ->assertSee('20001')
            ->assertSee('Rs 20.00 Cr');
    }

    public function test_monthly_brokerage_shows_one_brokers_items_with_payments_applied_oldest_first(): void
    {
        $this->post(route('parties.store'), ['name' => 'Ali', 'account_code' => '6001'])->assertRedirect();
        $this->post(route('parties.store'), ['name' => 'b.ali'])->assertSessionHasNoErrors();
        $this->post(route('parties.store'), ['name' => 'Kamran', 'account_code' => '5001'])->assertRedirect();
        $ali = Party::query()->where('name', 'B.Ali')->sole();
        $kamran = Party::query()->where('name', 'Kamran')->sole();
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Brokerage Buyer']);
        foreach ([['SC-ALI', $ali, 5], ['SC-KAM', $kamran, 2]] as [$number, $broker, $rate]) {
            BusinessEntry::create([
                'page' => 'sale-contract', 'entry_date' => '2026-11-01', 'contract_number' => $number,
                'party_id' => $buyer->id, 'broker_id' => $broker->id, 'description' => 'Contract',
                'yarn_type' => 'Cotton 30s', 'quantity' => 100, 'unit_price' => 100, 'amount' => 10000, 'brokerage' => $rate,
            ]);
        }
        foreach ([['SV-ALI-NOV', 'SC-ALI', '2026-11-20', 10], ['SV-ALI-DEC', 'SC-ALI', '2026-12-05', 4], ['SV-KAM-DEC', 'SC-KAM', '2026-12-06', 10]] as [$voucher, $contract, $date, $bags]) {
            $sale = BusinessEntry::create([
                'page' => 'sale-voucher', 'entry_date' => $date, 'voucher_number' => $voucher, 'contract_number' => $contract,
                'party_id' => $buyer->id, 'description' => 'Completed sale', 'yarn_type' => 'Cotton 30s',
                'quantity' => $bags, 'unit_price' => 100, 'amount' => $bags * 100,
                'posted' => true, 'confirmed_at' => $date.' 09:00:00', 'lifted' => true,
            ]);
            app(JournalPostingService::class)->sync($sale);
        }
        $payment = BusinessEntry::create([
            'page' => 'cash-payment', 'entry_date' => '2026-12-10', 'party_id' => $ali->id,
            'description' => 'Brokerage paid', 'payment_method' => 'Cash', 'amount' => 60,
        ]);
        $this->post(route('reports.day-book.toggle-posted', $payment))->assertRedirect();
        BusinessEntry::create([
            'page' => 'cash-payment', 'entry_date' => '2026-12-11', 'party_id' => $ali->id,
            'description' => 'Draft payment', 'payment_method' => 'Cash', 'amount' => 100,
        ]);

        $aliLedger = ChartAccount::query()->where('party_id', $ali->id)->sole();
        $this->assertSame(70.0, (float) $aliLedger->journalLines()->sum('credit'));

        $report = fn (array $filters) => $this->get(route('accounts.report', ['report' => 'monthly-brokerage', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1, ...$filters]));

        $report(['broker_id' => $ali->id, 'paid' => 'all'])
            ->assertOk()
            ->assertViewHas('brokerageTotal', 20.0)
            ->assertViewHas('paidTotal', 10.0)
            ->assertViewHas('dueTotal', 10.0)
            ->assertSee('SV-ALI-DEC')
            ->assertDontSee('SV-ALI-NOV')
            ->assertDontSee('SV-KAM-DEC')
            ->assertSeeText('B.Ali · 20001 · From 01/12/2026', false)
            ->assertSee(route('business.page', ['page' => 'sale-contract', 'record' => BusinessEntry::query()->where('contract_number', 'SC-ALI')->value('id')]), false)
            ->assertSee(route('business.page', ['page' => 'sale-voucher', 'record' => BusinessEntry::query()->where('voucher_number', 'SV-ALI-DEC')->value('id')]), false);

        $report(['paid' => 'no'])
            ->assertOk()
            ->assertViewHas('brokerageCount', 2)
            ->assertViewHas('dueTotal', 30.0)
            ->assertSee('Subtotal · B.Ali')
            ->assertSee('Subtotal · Kamran');

        $report(['broker_id' => $ali->id, 'paid' => 'yes'])
            ->assertOk()
            ->assertSee('No brokerage entries match these filters.');
    }

    public function test_expense_ledger_lists_business_and_home_expenses_with_opening_and_totals(): void
    {
        $expense = fn (string $page, string $date, string $name, float $amount): BusinessEntry => BusinessEntry::create([
            'page' => $page, 'entry_date' => $date, 'description' => $name, 'amount' => $amount,
            'entry_type' => $page === 'cash-detail' ? 'Expense' : null,
        ]);
        $tea = $expense('cash-detail', '2026-12-05', 'Office tea', 120);
        foreach ([$expense('cash-detail', '2026-11-20', 'November rent', 500), $tea, $expense('home-expenses', '2026-12-06', 'House electricity', 80)] as $entry) {
            $this->post(route('reports.day-book.toggle-posted', $entry))->assertRedirect();
        }
        $expense('cash-detail', '2026-12-07', 'Not posted yet', 999);
        $operating = ChartAccount::query()->where('posting_role', 'operating_expenses')->sole();
        $ledger = fn (array $filters = []) => $this->get(route('accounts.report', ['report' => 'expense-ledger', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1, ...$filters]));

        $ledger()
            ->assertOk()
            ->assertViewHas('openingBalance', 500.0)
            ->assertViewHas('totalDebit', 200.0)
            ->assertSeeInOrder(['Office tea', '620.00 Dr', 'House electricity', '700.00 Dr', 'Total of each expense'])
            ->assertSee(route('business.page', ['page' => 'cash-detail', 'record' => $tea->id]), false)
            ->assertDontSee('Not posted yet')
            ->assertDontSee('November rent');
        $ledger(['account_id' => $operating->id])
            ->assertOk()
            ->assertViewHas('totalDebit', 120.0)
            ->assertSee('Office tea')
            ->assertDontSee('House electricity')
            ->assertDontSee('Total of each expense');

        $choices = $this->get(route('accounts.report', 'expense-ledger'))->assertOk()->viewData('expenseAccounts');
        $this->assertTrue($choices->contains('posting_role', 'home_expenses'));
        $this->assertTrue($choices->contains('posting_role', 'brokerage_expense'));
        $this->assertFalse($choices->contains('posting_role', 'cost_of_goods_sold'));
        $this->get(route('dashboard'))->assertSee(route('accounts.report', 'expense-ledger'), false);
    }

    public function test_report_names_and_vouchers_link_to_ledgers_and_saved_entries(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Linked Buyer']);
        $receipt = BusinessEntry::create([
            'page' => 'cash-receipt', 'entry_date' => '2026-12-02', 'voucher_number' => 'CR-LINK',
            'party_id' => $buyer->id, 'description' => 'Linked receipt', 'payment_method' => 'Cash', 'amount' => 75,
        ]);
        $this->post(route('reports.day-book.toggle-posted', $receipt))->assertRedirect();
        $cash = ChartAccount::query()->where('posting_role', 'cash_in_hand')->sole();
        $recordUrl = route('business.page', ['page' => 'cash-receipt', 'record' => $receipt->id]);

        $this->get(route('accounts.report', ['report' => 'trial-balance', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSee('account_id='.$cash->id.'&amp;', false);

        $this->get(route('accounts.report', ['report' => 'selected-ledger', 'account_id' => $cash->id, 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertOk()
            ->assertSee('Cash in Hand')
            ->assertSee('75.00 Dr')
            ->assertSee($recordUrl, false)
            ->assertSee('party_id='.$buyer->id.'&amp;', false);

        $this->get(route('accounts.report', ['report' => 'selected-ledger', 'account_id' => $cash->parent_id, 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertOk()
            ->assertSee('group account, all accounts under it')
            ->assertSee('75.00 Dr');

        $this->get(route('accounts.report', ['report' => 'day-book', 'from' => '2026-12-01', 'to' => '2026-12-31', 'posted' => 'yes', 'preview' => 1]))
            ->assertOk()
            ->assertSee($recordUrl, false)
            ->assertSee('party_id='.$buyer->id.'&amp;', false);
    }

    public function test_quality_links_open_a_stock_history_and_not_lifted_lists_only_pending_dos(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'History Supplier']);
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'History Buyer']);
        $broker = Party::create(['type' => 'Broker', 'name' => 'History Broker']);
        $yarn = ['yarn_type' => 'History 30s', 'quality_code' => '1234', 'unit_price' => 100];
        BusinessEntry::create(['page' => 'purchase-voucher', 'entry_date' => '2026-01-01', 'voucher_number' => 'PV-HIST', 'reference' => 'PV-HIST', 'party_id' => $supplier->id, 'description' => 'In', 'quantity' => 10, 'amount' => 1000, ...$yarn]);
        BusinessEntry::create(['page' => 'sale-contract', 'entry_date' => '2026-01-01', 'contract_number' => 'SC-HIST', 'party_id' => $buyer->id, 'broker_id' => $broker->id, 'description' => 'Contract', 'quantity' => 10, 'amount' => 1000, ...$yarn]);
        foreach ([['DO-LIFTED', 4, true], ['DO-WAITING', 3, false]] as [$number, $bags, $lifted]) {
            BusinessEntry::create(['page' => 'sale-voucher', 'entry_date' => '2026-01-02', 'delivery_order_number' => $number, 'reference' => $number, 'contract_number' => 'SC-HIST', 'party_id' => $buyer->id, 'description' => 'Out', 'quantity' => $bags, 'amount' => $bags * 100, 'lifted' => $lifted, 'posted' => true, 'confirmed_at' => '2026-01-02 09:00:00', ...$yarn]);
        }

        $this->get(route('accounts.report', ['report' => 'stock-report', 'quality' => 'History 30s', 'preview' => 1]))
            ->assertOk()
            ->assertSeeInOrder(['STOCK HISTORY', 'PV-HIST', '10', 'DO-LIFTED', '4', '6', 'DO-WAITING', '3', '6']);
        $this->get(route('accounts.report', ['report' => 'stock-report', 'quality' => 'History 30s', 'lifted' => 'yes', 'preview' => 1]))
            ->assertOk()->assertSee('DO-LIFTED')->assertDontSee('DO-WAITING')->assertDontSee('PV-HIST');
        $this->get(route('accounts.report', ['report' => 'stock-report', 'quality' => 'History 30s', 'lifted' => 'no', 'preview' => 1]))
            ->assertOk()->assertSee('DO-WAITING')->assertDontSee('DO-LIFTED')->assertDontSee('PV-HIST');
        $this->get(route('accounts.report', 'stock-not-lifted'))
            ->assertOk()
            ->assertSee('DO-WAITING')
            ->assertDontSee('DO-LIFTED');
        $this->get(route('accounts.report', ['report' => 'stock-report', 'preview' => 1]))
            ->assertOk()
            ->assertViewHas('stockSummary', fn ($rows) => $rows->firstWhere('type', 'History 30s')['not_lifted'] === 3.0);
        $this->get(route('accounts.report', ['report' => 'daily-sale-paper', 'from' => '2026-01-01', 'to' => '2026-01-31', 'preview' => 1]))
            ->assertOk()
            ->assertSee('party_id='.$broker->id.'&amp;', false);
    }
}
