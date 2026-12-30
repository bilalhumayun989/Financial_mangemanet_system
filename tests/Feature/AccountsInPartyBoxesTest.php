<?php

namespace Tests\Feature;

use App\Accounting\ChartAccountService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountsInPartyBoxesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_party_box_offers_loans_capital_and_expenses_after_the_parties(): void
    {
        $supplier = $this->supplier('Pak Mill');
        $loan = $this->account('Long-Term Loans');
        foreach (['cash-payment' => 'parties', 'cash-receipt' => 'parties', 'cash-detail' => 'parties', 'capital-tracking' => 'parties', 'purchase-contract' => 'suppliers', 'purchase-voucher' => 'invoiceParties', 'sale-contract' => 'buyers', 'sale-voucher' => 'brokers'] as $page => $list) {
            $options = collect($this->get(route('business.page', $page))->assertOk()->viewData($list));

            $this->assertSame($supplier->id, data_get($options->first(), 'id'), $page);
            $this->assertSame('Loan / Liability · Long term liability', data_get($options->firstWhere('id', 'account-'.$loan->id), 'type'), $page);
            $names = $options->map(fn ($option) => data_get($option, 'name'));
            $this->assertEmpty(array_diff(['Owner Capital', 'Rent and Utilities', 'Home Expenses'], $names->all()), $page);
            $this->assertNotContains('Retained Earnings', $names, 'Year-end accounts are never chosen by hand.');
            $this->assertNotContains('Suppliers', $names, 'Groups do not take entries.');
        }
        $this->assertSame(0, Party::whereNotNull('chart_account_id')->count(), 'Opening a page must not save anything.');
    }

    public function test_a_payment_to_an_expense_and_a_receipt_from_a_loan_post_to_those_accounts(): void
    {
        [$rent, $loan] = [$this->account('Rent and Utilities'), $this->account('Long-Term Loans')];

        $payment = $this->saveCash('cash-payment', 'account-'.$rent->id, 500);
        $this->assertSame([[$rent->id, 500.0, 0.0], [$this->role('cash_in_hand'), 0.0, 500.0]], $this->postInDayBook($payment));
        $receipt = $this->saveCash('cash-receipt', 'account-'.$loan->id, 9000, 'Bank');
        $this->assertSame([[$this->role('cash_at_bank'), 9000.0, 0.0], [$loan->id, 0.0, 9000.0]], $this->postInDayBook($receipt));

        // The same account is used again without a second record, and the pages now send its party id.
        $this->saveCash('cash-payment', 'account-'.$rent->id, 100);
        $party = Party::where('chart_account_id', $rent->id)->sole();
        $this->assertSame(['Rent and Utilities', $rent->code], [$party->name, $party->account_code]);
        $this->assertTrue(collect($this->get(route('business.page', 'cash-payment'))->viewData('parties'))->contains('id', $party->id));

        // It is an account, not a contact.
        $this->get(route('parties.index'))->assertViewHas('parties', fn ($parties): bool => $parties->isEmpty());
        $this->get(route('accounts.report', 'ledger-summary'))->assertOk()->assertViewHas('partyRows', fn ($rows): bool => $rows->isEmpty());
        $this->get(route('accounts.report', ['report' => 'cash-payment-report', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertOk()->assertViewHas('total', 600.0)->assertViewHas('parties', fn ($parties): bool => $parties->pluck('id')->all() === [$party->id]);
    }

    public function test_accounts_work_as_supplier_buyer_broker_and_invoice_name(): void
    {
        [$loan, $capital, $accrued] = [$this->account('Long-Term Loans'), $this->account('Owner Capital'), $this->account('Accrued Expenses')];
        $goods = ['entry_date' => '2026-12-05', 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 10, 'unit_price' => 100];

        $this->post(route('business.store', 'purchase-voucher'), [...$goods, 'party_id' => 'account-'.$loan->id, 'invoice_party_id' => 'account-'.$capital->id])->assertSessionHasNoErrors();
        $purchase = BusinessEntry::where('page', 'purchase-voucher')->sole();
        $this->assertSame('Owner Capital', $purchase->invoice_name);
        $this->assertContains([$loan->id, 0.0, 1000.0], $this->postInDayBook($purchase));

        $this->post(route('business.store', 'sale-voucher'), [...$goods, 'party_id' => 'account-'.$capital->id, 'broker_id' => 'account-'.$accrued->id, 'brokerage' => 2])->assertSessionHasNoErrors();
        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        foreach (['toggle-posted', 'confirm', 'complete'] as $step) {
            $this->post(route('reports.day-book.'.$step, $sale))->assertSessionHasNoErrors();
        }
        $lines = $this->lines($sale);
        $this->assertContains([$capital->id, 1000.0, 0.0], $lines);
        $this->assertContains([$accrued->id, 0.0, 20.0], $lines);
        $this->get(route('dashboard'))->assertOk();

        foreach (['purchase-contract', 'sale-contract'] as $page) {
            $this->post(route('business.store', $page), [...$goods, 'party_id' => 'account-'.$loan->id, 'description' => 'Contract'])->assertSessionHasNoErrors();
            $this->assertSame('Long-Term Loans', BusinessEntry::where('page', $page)->sole()->party->name);
        }

        // The ledger of the account shows the invoice that names it.
        $this->ledger(['account_id' => $capital->id])->assertSee('Invoices in the name of Owner Capital');
    }

    /**
     * @return array<string, array{string, ?string, string, bool}>
     */
    public static function cashPages(): array
    {
        return [
            'cash out' => ['cash-detail', 'Cash Out', 'Freight and Delivery', true],
            'cash in' => ['cash-detail', 'Cash In', 'Long-Term Loans', false],
            'expense' => ['cash-detail', 'Expense', 'Rent and Utilities', true],
            'income' => ['cash-detail', 'Income', 'Service Revenue', false],
            'asset' => ['cash-detail', 'Asset', 'Vehicles', true],
            'capital' => ['capital-tracking', null, 'Long-Term Loans', false],
        ];
    }

    #[DataProvider('cashPages')]
    public function test_cash_pages_post_to_the_account_that_was_picked(string $page, ?string $type, string $name, bool $moneyOut): void
    {
        $account = $this->account($name);
        $this->post(route('business.store', $page), ['entry_date' => '2026-12-05', 'party_id' => 'account-'.$account->id, 'entry_type' => $type, 'description' => 'Picked', 'amount' => 70])->assertSessionHasNoErrors();

        $cash = $this->role('cash_in_hand');
        $this->assertSame(
            $moneyOut ? [[$account->id, 70.0, 0.0], [$cash, 0.0, 70.0]] : [[$cash, 70.0, 0.0], [$account->id, 0.0, 70.0]],
            $this->postInDayBook(BusinessEntry::sole()),
        );
    }

    /**
     * @return array<string, array{string, string, string, array<string, mixed>}>
     */
    public static function sameAccountTwice(): array
    {
        $goods = ['yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 1, 'unit_price' => 10, 'description' => 'Same'];

        return [
            'cash paid to cash' => ['cash-payment', 'party_id', 'cash_in_hand', ['lines' => [['payment_method' => 'Cash', 'amount' => 5]]]],
            'bank received from bank' => ['cash-receipt', 'party_id', 'cash_at_bank', ['lines' => [['payment_method' => 'Bank', 'amount' => 5]]]],
            'stock bought from stock' => ['purchase-voucher', 'party_id', 'inventory', $goods],
            'sale sold to sales' => ['sale-contract', 'party_id', 'sales_revenue', $goods],
            'brokerage earned by brokerage' => ['sale-voucher', 'broker_id', 'brokerage_expense', $goods],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[DataProvider('sameAccountTwice')]
    public function test_the_same_account_cannot_be_on_both_sides(string $page, string $field, string $role, array $data): void
    {
        $party = Party::create(['type' => 'Buyer', 'name' => 'Other Side']);
        app(ChartAccountService::class)->ensurePartyAccount($party);
        $this->post(route('business.store', $page), ['entry_date' => '2026-12-05', 'party_id' => $party->id, ...$data, $field => 'account-'.$this->role($role)])
            ->assertSessionHasErrors($field);
        $this->assertSame(0, BusinessEntry::count());
    }

    public function test_groups_closing_accounts_and_inactive_accounts_are_refused(): void
    {
        $inactive = $this->account('Vehicles');
        $inactive->update(['is_active' => false]);
        foreach ([$this->account('Capital A/C')->id, $this->role('retained_earnings'), $inactive->id, 99999] as $accountId) {
            $this->post(route('business.store', 'cash-payment'), ['entry_date' => '2026-12-05', 'party_id' => 'account-'.$accountId, 'lines' => [['payment_method' => 'Cash', 'amount' => 5]]])
                ->assertSessionHasErrors('party_id');
        }
        $this->assertSame(0, BusinessEntry::count());
    }

    public function test_the_popup_opens_a_loan_capital_or_expense_account_ready_to_use(): void
    {
        $codes = $this->get(route('business.page', 'cash-payment'))->viewData('newAccountCodes');
        $this->assertSame(['Buyer', 'Broker', 'Supplier'], array_values(array_intersect(['Buyer', 'Broker', 'Supplier'], array_keys($codes))));
        $this->assertArrayNotHasKey('Partner · Partner Current Accounts', $codes);

        foreach (['Loan / Liability · Long term liability' => 'Mill', 'Capital · Capital A/C' => 'Mill Capital', 'Expense · Administrative Exp Office' => 'Tea'] as $kind => $name) {
            $code = $codes[$kind][0];
            $response = $this->postJson(route('parties.quick-store'), ['name' => $name, 'account_code' => $code])
                ->assertCreated()->assertJsonPath('party.name', $name)->assertJsonPath('party.type', $kind)->assertJsonPath('party.account_code', $code);

            $account = ChartAccount::where('code', $code)->sole();
            $this->assertSame([$name, $account->parent->category, $account->parent->normal_balance], [$account->name, $account->category, $account->normal_balance]);
            $payment = $this->saveCash('cash-payment', $response->json('party.id'), 25);
            $this->assertContains([$account->id, 25.0, 0.0], $this->postInDayBook($payment));

            $this->postJson(route('parties.quick-store'), ['name' => 'Again', 'account_code' => $code])->assertJsonValidationErrors('account_code');
        }
        $this->get(route('accounts.report', 'expense-ledger'))->assertOk()->assertSee('Tea');
    }

    public function test_main_ledger_lists_and_opens_expenses_and_whole_groups(): void
    {
        $supplier = $this->supplier('Pak Mill');
        [$rent, $group] = [$this->account('Rent and Utilities'), $this->account('Administrative Exp Office')];
        $this->postInDayBook($this->saveCash('cash-payment', 'account-'.$rent->id, 500));

        foreach (['selected-ledger', 'selected-ledger-cash-flow'] as $report) {
            $this->get(route('accounts.report', $report))->assertOk()
                ->assertSee('Pak Mill')
                ->assertSee('Rent and Utilities · '.$rent->code.' · Expense · Administrative Exp Office')
                ->assertSee('Administrative Exp Office · '.$group->code.' · Expense · whole group');
        }

        // The account, its group, and the party record that stands for it all lead to the same lines.
        foreach (['account-'.$rent->id, 'account-'.$group->id, (string) Party::where('chart_account_id', $rent->id)->value('id')] as $picked) {
            $this->ledger(['party_id' => $picked])->assertViewHas('ledgerEntries', fn ($rows): bool => $rows->sole()->ledger_effect === 500.0);
        }
        $this->ledger(['party_id' => $supplier->id])->assertViewHas('selectedParty', fn ($party): bool => $party->is($supplier));
        $this->get(route('accounts.report', ['report' => 'selected-ledger', 'account_id' => $rent->id]))
            ->assertViewHas('selectedAccount', fn ($account): bool => $account->is($rent));
    }

    public function test_renaming_the_account_renames_it_on_vouchers(): void
    {
        $rent = $this->account('Rent and Utilities');
        $payment = $this->saveCash('cash-payment', 'account-'.$rent->id, 500);

        $this->put(route('chart-accounts.update', $rent), [...$rent->only(['code', 'category', 'normal_balance', 'parent_id']), 'name' => 'Shop Rent', 'is_active' => 1])->assertSessionHasNoErrors();

        $this->assertSame('Shop Rent', $payment->fresh()->party->name);
    }

    private function account(string $name): ChartAccount
    {
        return ChartAccount::where('name', $name)->sole();
    }

    private function role(string $role): int
    {
        return (int) ChartAccount::where('posting_role', $role)->value('id');
    }

    private function supplier(string $name): Party
    {
        $party = Party::create(['type' => 'Supplier', 'name' => $name]);
        app(ChartAccountService::class)->ensurePartyAccount($party);

        return $party->fresh();
    }

    private function saveCash(string $page, int|string $party, float $amount, string $method = 'Cash'): BusinessEntry
    {
        $this->post(route('business.store', $page), ['entry_date' => '2026-12-05', 'party_id' => $party, 'lines' => [['payment_method' => $method, 'amount' => $amount]]])->assertSessionHasNoErrors();

        return BusinessEntry::where('page', $page)->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function ledger(array $filters): TestResponse
    {
        return $this->get(route('accounts.report', ['report' => 'selected-ledger', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1, ...$filters]))->assertOk();
    }

    /**
     * @return list<array{int, float, float}>
     */
    private function postInDayBook(BusinessEntry $entry): array
    {
        $this->post(route('reports.day-book.toggle-posted', $entry))->assertSessionHasNoErrors();

        return $this->lines($entry);
    }

    /**
     * @return list<array{int, float, float}>
     */
    private function lines(BusinessEntry $entry): array
    {
        return JournalEntry::where('source_business_entry_id', $entry->id)->sole()->lines()->orderBy('id')->get()
            ->map(fn ($line): array => [$line->chart_account_id, (float) $line->debit, (float) $line->credit])->all();
    }
}
