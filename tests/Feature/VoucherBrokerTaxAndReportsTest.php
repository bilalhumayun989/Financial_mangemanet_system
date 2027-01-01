<?php

namespace Tests\Feature;

use App\Accounting\ChartAccountService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherBrokerTaxAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_without_a_contract_posts_its_own_broker_and_optional_tax(): void
    {
        [$buyer, $broker] = [$this->party('Buyer', 'Direct Buyer'), $this->party('Broker', 'Direct Broker')];
        $this->stock(20);

        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, [
            'broker_id' => $broker->id, 'brokerage' => 3, 'tax_percent' => 5, 'remarks' => 'Handle with care',
        ]))->assertSessionHasNoErrors();

        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->assertSame([$broker->id, '1000.00', '50.00', '1050.00', 'Handle with care'], [
            $sale->broker_id, number_format($sale->quantity * $sale->unit_price, 2, '.', ''), $sale->sales_tax, $sale->amount, $sale->remarks,
        ]);

        $this->completeSale($sale);
        $lines = $this->journalLines($sale);
        $this->assertSame([1050.0, 0.0], $lines[$this->partyAccount($buyer)]);
        $this->assertSame([0.0, 1000.0], $lines[$this->roleAccount('sales_revenue')]);
        $this->assertSame([0.0, 50.0], $lines[$this->roleAccount('output_tax')]);
        $this->assertSame([30.0, 0.0], $lines[$this->roleAccount('brokerage_expense')]);
        $this->assertSame([0.0, 30.0], $lines[$this->partyAccount($broker)]);

        $dates = ['from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1];
        $this->get(route('accounts.report', ['report' => 'monthly-brokerage', ...$dates]))
            ->assertOk()->assertSee('Direct Broker')->assertSee('30.00');
        $this->get(route('accounts.report', ['report' => 'daily-sale-paper', ...$dates]))
            ->assertOk()->assertSee('party_id='.$broker->id.'&amp;', false)->assertSee('1,050.00');
    }

    public function test_a_brokerage_account_without_a_main_party_earns_its_brokerage(): void
    {
        $brokerId = $this->postJson(route('parties.brokerage-account'), ['name' => 'b.kamran'])->assertCreated()->json('party.id');
        $broker = Party::query()->findOrFail($brokerId);
        $this->stock(20);

        $this->post(route('business.store', 'sale-voucher'), $this->sale($this->party('Buyer', 'Direct Buyer'), [
            'broker_id' => $broker->id, 'brokerage' => 3,
        ]))->assertSessionHasNoErrors();
        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->completeSale($sale);

        $this->assertSame([0.0, 30.0], $this->journalLines($sale)[$this->partyAccount($broker)]);
        $this->assertSame('20001', $broker->fresh()->account_code);
        $this->get(route('accounts.report', ['report' => 'monthly-brokerage', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertOk()->assertSee('B.Kamran')->assertSee('30.00');
        $this->get(route('accounts.report', ['report' => 'trial-balance', 'party_id' => $broker->id]))->assertOk()->assertSee('Rs 30.00 Cr');
    }

    public function test_sale_without_tax_or_broker_still_works_and_a_rate_needs_a_broker(): void
    {
        $buyer = $this->party('Buyer', 'Plain Buyer');
        $this->stock(20);

        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['brokerage' => 3]))
            ->assertSessionHasErrors('broker_id');
        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['tax_percent' => '', 'broker_id' => '', 'brokerage' => '']))
            ->assertSessionHasNoErrors();

        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->assertSame(['1000.00', '0.00', null], [$sale->amount, $sale->sales_tax, $sale->broker_id]);
        $this->completeSale($sale);
        $this->assertArrayNotHasKey($this->roleAccount('output_tax'), $this->journalLines($sale));
    }

    public function test_a_contract_always_decides_the_broker_of_a_sale(): void
    {
        [$buyer, $contractBroker, $otherBroker] = [$this->party('Buyer', 'Contract Buyer'), $this->party('Broker', 'Contract Broker'), $this->party('Broker', 'Other Broker')];
        $this->stock(20);
        BusinessEntry::create(['page' => 'sale-contract', 'entry_date' => '2026-12-01', 'contract_number' => 'SC-0001', 'party_id' => $buyer->id, 'broker_id' => $contractBroker->id, 'brokerage' => 2, 'description' => 'Contract', 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 10, 'unit_price' => 100, 'amount' => 1000]);

        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['contract_number' => 'SC-0001', 'broker_id' => $otherBroker->id, 'brokerage' => 9]))
            ->assertSessionHasNoErrors();

        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->completeSale($sale);
        $lines = $this->journalLines($sale);
        $this->assertSame([0.0, 20.0], $lines[$this->partyAccount($contractBroker)]);
        $this->assertArrayNotHasKey($this->partyAccount($otherBroker), $lines);
    }

    public function test_purchase_without_a_contract_keeps_its_broker_tax_and_invoice_and_the_paper_filters_by_invoice(): void
    {
        [$supplier, $broker] = [$this->party('Supplier', 'Tax Supplier'), $this->party('Broker', 'Buying Broker')];
        $this->party('Buyer', 'Beta Mills');
        $purchase = fn (array $extra): array => ['entry_date' => '2026-12-05', 'party_id' => $supplier->id, 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 10, 'unit_price' => 100, ...$extra];

        $this->post(route('business.store', 'purchase-voucher'), $purchase(['broker_id' => $broker->id, 'tax_percent' => 10, 'invoice_name' => 'Alpha Traders', 'inventory_number' => 'INV-77', 'sold_to' => 'Beta Mills']))->assertSessionHasNoErrors();
        $this->post(route('business.store', 'purchase-voucher'), $purchase(['invoice_name' => 'Gamma Textiles']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('business_entries', ['voucher_number' => 'PV-0001', 'broker_id' => $broker->id, 'sales_tax' => 100, 'amount' => 1100, 'invoice_name' => 'Alpha Traders', 'inventory_number' => 'INV-77', 'sold_to' => 'Beta Mills']);
        foreach (['Alpha', 'INV-77', 'beta mills'] as $invoice) {
            $this->get(route('accounts.report', ['report' => 'purchase-paper', 'from' => '2026-12-01', 'to' => '2026-12-31', 'invoice' => $invoice, 'preview' => 1]))
                ->assertOk()->assertSee('PV-0001')->assertSee('Buying Broker')->assertDontSee('PV-0002');
        }
    }

    public function test_invoice_name_and_sold_to_are_parties_linked_to_their_ledger(): void
    {
        [$supplier, $invoiceFirm, $customer] = [$this->party('Supplier', 'Real Supplier'), $this->party('Supplier', 'Invoice Firm'), $this->party('Buyer', 'Final Customer')];
        $purchase = ['entry_date' => '2026-12-05', 'party_id' => $supplier->id, 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 10, 'unit_price' => 100, 'inventory_number' => 'INV-9'];
        foreach (['purchase-voucher', 'sale-voucher'] as $page) {
            $this->get(route('business.page', $page))->assertOk()
                ->assertSee('name="invoice_party_id"', false)->assertSee('name="sold_to_party_id"', false)
                ->assertViewHas('invoiceParties', fn ($parties): bool => $parties->pluck('name')->take(3)->all() === ['Final Customer', 'Invoice Firm', 'Real Supplier']);
        }

        // A chosen party gives its own name; a name alone is matched to the saved party.
        $this->post(route('business.store', 'purchase-voucher'), [...$purchase, 'invoice_party_id' => $invoiceFirm->id, 'invoice_name' => '6002 · Invoice Firm', 'sold_to' => 'final customer'])->assertSessionHasNoErrors();
        $entry = BusinessEntry::where('page', 'purchase-voucher')->sole();
        $this->assertSame(['Invoice Firm', $invoiceFirm->id, 'Final Customer', $customer->id], [$entry->invoice_name, $entry->invoice_party_id, $entry->sold_to, $entry->sold_to_party_id]);

        $ledger = fn (Party $party) => $this->get(route('accounts.report', ['report' => 'selected-ledger', 'party_id' => $party->id, 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))->assertOk();
        $ledger($invoiceFirm)->assertDontSee('PV-0001');
        $this->post(route('reports.day-book.toggle-posted', $entry))->assertSessionHasNoErrors();

        // Sold To buys from the supplier; the firm named on the invoice sees it for reference only.
        $this->assertEquals([$this->partyAccount($customer) => [1000.0, 0.0], $this->partyAccount($supplier) => [0.0, 1000.0]], $this->journalLines($entry));
        $this->assertArrayNotHasKey($this->partyAccount($invoiceFirm), $this->journalLines($entry));
        $ledger($invoiceFirm)->assertViewHas('openingBalance', 0.0)->assertViewHas('ledgerEntries', fn ($rows): bool => $rows->isEmpty())
            ->assertSee('Invoices in the name of Invoice Firm')->assertSee('PV-0001')->assertSee('INV-9')
            ->assertSeeInOrder(['Direct 30s · 3030', 'Total Purchases (1)', '1,000.00'])->assertDontSee('Total Sales (');
        $ledger($customer)->assertDontSee('Invoices in the name of')->assertSee('PV-0001')->assertSee('Invoice bought: Direct 30s');
        $ledger($supplier)->assertDontSee('Invoices in the name of');

        $this->get(route('accounts.report', ['report' => 'purchase-paper', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertOk()->assertSee('party_id='.$invoiceFirm->id.'&amp;', false)->assertSee('party_id='.$customer->id.'&amp;', false);

        // Renaming the party renames it on its invoices, and its history keeps it from being deleted.
        $this->put(route('parties.update', $invoiceFirm), ['type' => 'Supplier', 'name' => 'Renamed Firm'])->assertSessionHasNoErrors();
        $this->assertSame('Renamed Firm', $entry->fresh()->invoice_name);
        $this->delete(route('parties.destroy', $customer));
        $this->assertDatabaseHas('parties', ['id' => $customer->id]);

        $this->put(route('business.update', ['page' => 'purchase-voucher', 'entry' => $entry]), [...$purchase, 'voucher_number' => 'PV-0001', 'invoice_party_id' => '', 'invoice_name' => '', 'sold_to_party_id' => '', 'sold_to' => ''])->assertSessionHasNoErrors();
        $this->assertSame([null, null, null, null], array_values($entry->fresh()->only(['invoice_name', 'invoice_party_id', 'sold_to', 'sold_to_party_id'])));
    }

    public function test_invoice_sold_to_supplies_the_buyer_on_a_sale_and_no_stock_or_profit_moves(): void
    {
        [$buyer, $soldTo, $broker] = [$this->party('Buyer', 'Paying Buyer'), $this->party('Supplier', 'Sold To Firm'), $this->party('Broker', 'Deal Broker')];
        $this->stock(20);
        $sale = $this->sale($buyer, ['tax_percent' => 5, 'broker_id' => $broker->id, 'brokerage' => 2]);

        $this->post(route('business.store', 'sale-voucher'), [...$sale, 'sold_to' => 'Nobody Saved'])->assertSessionHasErrors('sold_to');
        $this->post(route('business.store', 'sale-voucher'), [...$sale, 'sold_to_party_id' => $buyer->id])->assertSessionHasErrors('sold_to');
        $this->post(route('business.store', 'sale-voucher'), [...$sale, 'sold_to_party_id' => $soldTo->id])->assertSessionHasNoErrors();
        $entry = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->get(route('accounts.report', 'stock-not-lifted'))->assertOk()->assertSee('Supplied by Sold To Firm');
        $this->completeSale($entry);

        $this->assertEquals([
            $this->partyAccount($buyer) => [1050.0, 0.0],
            $this->partyAccount($soldTo) => [0.0, 1050.0],
            $this->roleAccount('brokerage_expense') => [20.0, 0.0],
            $this->partyAccount($broker) => [0.0, 20.0],
        ], $this->journalLines($entry));
        $this->get(route('accounts.report', ['report' => 'stock-report', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertViewHas('stockSummary', fn ($rows): bool => $rows->sole()['in_stock'] === 20.0);
        $this->get(route('accounts.report', ['report' => 'recovery-report', 'as_of' => '2026-12-31', 'preview' => 1]))
            ->assertViewHas('totalReceivable', 1050.0)->assertViewHas('totalPayable', 1070.0);
    }

    public function test_a_purchase_sold_to_a_party_is_recovered_from_it_and_does_not_change_the_cost_of_our_stock(): void
    {
        [$supplier, $soldTo, $buyer] = [$this->party('Supplier', 'Yarn Supplier'), $this->party('Buyer', 'Sold To Firm'), $this->party('Buyer', 'Stock Buyer')];
        $this->stock(20);
        $this->post(route('business.store', 'purchase-voucher'), [...$this->sale($supplier), 'unit_price' => 500, 'sold_to_party_id' => $soldTo->id])->assertSessionHasNoErrors();
        $purchase = BusinessEntry::where('page', 'purchase-voucher')->latest('id')->first();
        $this->post(route('reports.day-book.toggle-posted', $purchase))->assertSessionHasNoErrors();

        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer))->assertSessionHasNoErrors();
        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->completeSale($sale);
        $this->assertSame([800.0, 0.0], $this->journalLines($sale)[$this->roleAccount('cost_of_goods_sold')]);

        $recovery = $this->get(route('accounts.report', ['report' => 'recovery-report', 'as_of' => '2026-12-31', 'status' => 'all', 'preview' => 1]))->assertOk();
        $this->assertSame(['Sold To Firm' => 5000.0, 'Stock Buyer' => 1000.0], $recovery->viewData('recoveryRows')->mapWithKeys(fn ($row): array => [$row->party->name => (float) $row->recovery_outstanding])->sortKeys()->all());
    }

    public function test_invoice_report_lists_only_invoices_with_both_khatas(): void
    {
        [$supplier, $soldTo, $buyer] = [$this->party('Supplier', 'Yarn Supplier'), $this->party('Buyer', 'Sold To Firm'), $this->party('Buyer', 'Plain Buyer')];
        $this->post(route('business.store', 'purchase-voucher'), [...$this->sale($supplier), 'inventory_number' => 'INV-5', 'sold_to_party_id' => $soldTo->id])->assertSessionHasNoErrors();
        $this->post(route('business.store', 'purchase-voucher'), $this->sale($supplier))->assertSessionHasNoErrors();
        $this->post(route('business.store', 'sale-voucher'), [...$this->sale($buyer), 'quantity' => 4, 'sold_to_party_id' => $soldTo->id])->assertSessionHasNoErrors();
        $report = fn (array $filters = []) => $this->get(route('accounts.report', ['report' => 'invoice-report', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1, ...$filters]))->assertOk();

        $report()->assertSee('INV-5')->assertDontSee('PV-0002')->assertSee('Not posted')->assertSee('Total Purchases (1)')->assertSee('Total Sales (1)');
        $report(['type' => 'sale'])->assertDontSee('INV-5')->assertSee('SV-0001');
        $report(['party_id' => $soldTo->id])->assertViewHas('partyDebit', 0.0);
        $report(['party_id' => $supplier->id])->assertSee('INV-5')->assertDontSee('SV-0001');
        $report(['party_id' => $buyer->id])->assertDontSee('INV-5')->assertSee('SV-0001');
        $report()->assertSeeInOrder(['PV-0001', 'Yarn Supplier', 'Sold To Firm', 'INV-5', 'SV-0001', 'Sold To Firm', 'Plain Buyer']);

        $this->post(route('reports.day-book.toggle-posted', BusinessEntry::where('voucher_number', 'PV-0001')->sole()))->assertSessionHasNoErrors();
        $this->stock(20);
        $this->completeSale(BusinessEntry::where('page', 'sale-voucher')->sole());
        $report(['party_id' => $soldTo->id])->assertViewHas('partyDebit', 1000.0)->assertViewHas('partyCredit', 400.0)
            ->assertSeeInOrder(['Net of these invoices', 'Rs 600.00 Dr', 'In khata']);
    }

    public function test_the_main_ledger_has_a_separate_choice_for_only_the_invoices_of_a_party(): void
    {
        [$supplier, $hassan] = [$this->party('Supplier', 'Yarn Supplier'), $this->party('Buyer', 'Hassan')];
        $this->stock(20);
        $this->post(route('business.store', 'purchase-voucher'), [...$this->sale($supplier), 'sold_to_party_id' => $hassan->id])->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.toggle-posted', BusinessEntry::where('sold_to_party_id', $hassan->id)->sole()))->assertSessionHasNoErrors();
        $this->post(route('business.store', 'sale-voucher'), $this->sale($hassan, ['quantity' => 3]))->assertSessionHasNoErrors();
        $this->completeSale(BusinessEntry::where('page', 'sale-voucher')->sole());

        $this->get(route('accounts.report', 'selected-ledger'))->assertOk()
            ->assertSee('value="invoice-'.$hassan->id.'"', false)->assertDontSee('value="invoice-'.$supplier->id.'"', false);
        $ledger = fn (string $choice) => $this->get(route('accounts.report', ['report' => 'selected-ledger', 'party_id' => $choice, 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))->assertOk();
        $effects = fn (array $amounts) => fn ($rows): bool => $rows->pluck('ledger_effect')->all() === $amounts;
        $ledger((string) $hassan->id)->assertViewHas('ledgerEntries', $effects([1000.0, 300.0]))->assertDontSee('Hassan - Invoice');
        $ledger('invoice-'.$hassan->id)->assertViewHas('ledgerEntries', $effects([1000.0]))->assertSee('Hassan - Invoice')->assertSee('Open the full ledger');

        // An invoice that only carries the name is in the same table, without changing the balance.
        $this->post(route('business.store', 'purchase-voucher'), [...$this->sale($supplier), 'entry_date' => '2026-12-20', 'quantity' => 5, 'invoice_party_id' => $hassan->id])->assertSessionHasNoErrors();
        $named = BusinessEntry::where('invoice_party_id', $hassan->id)->sole();
        $ledger('invoice-'.$hassan->id)->assertViewHas('ledgerEntries', $effects([1000.0]));
        $this->post(route('reports.day-book.toggle-posted', $named))->assertSessionHasNoErrors();
        $ledger('invoice-'.$hassan->id)->assertViewHas('ledgerEntries', $effects([1000.0, 0.0]))->assertDontSee('Invoices in the name of')
            ->assertSeeInOrder(['Sold To', '1,000.00 Dr', $named->voucher_number, 'Invoice Name', '500.00', '1,000.00 Dr', 'Total (2 invoices)']);
        $ledger((string) $hassan->id)->assertViewHas('ledgerEntries', $effects([1000.0, 300.0]))->assertSee('Invoices in the name of Hassan');

        // Earlier invoices are brought forward.
        $this->get(route('accounts.report', ['report' => 'selected-ledger', 'party_id' => 'invoice-'.$hassan->id, 'from' => '2026-12-15', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertViewHas('openingBalance', 1000.0)->assertViewHas('ledgerEntries', $effects([0.0]));
    }

    public function test_every_party_box_accepts_any_party_type(): void
    {
        [$buyer, $supplier, $broker] = [$this->party('Buyer', 'Any Buyer'), $this->party('Supplier', 'Any Supplier'), $this->party('Broker', 'Any Broker')];
        foreach (['sale-voucher' => 'buyers', 'purchase-voucher' => 'suppliers', 'purchase-contract' => 'brokers', 'cash-payment' => 'parties', 'cash-receipt' => 'parties'] as $page => $list) {
            $response = $this->get(route('business.page', $page))->assertOk();
            $this->assertEqualsCanonicalizing(['Any Buyer', 'Any Supplier', 'Any Broker'], $response->viewData($list)->pluck('name')->take(3)->all());
            $this->assertEqualsCanonicalizing(['Buyer', 'Supplier', 'Broker'], array_keys($response->viewData('availablePartyCodes')));
        }

        // Buy from the buyer, name the broker on the invoice, then sell to the supplier with the buyer as broker.
        $this->post(route('business.store', 'purchase-voucher'), ['entry_date' => '2026-12-05', 'party_id' => $buyer->id, 'invoice_party_id' => $broker->id, 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 20, 'unit_price' => 80])->assertSessionHasNoErrors();
        $purchase = BusinessEntry::where('page', 'purchase-voucher')->sole();
        $this->assertSame('Any Broker', $purchase->invoice_name);
        $this->post(route('reports.day-book.toggle-posted', $purchase))->assertSessionHasNoErrors();
        $this->assertSame([0.0, 1600.0], $this->journalLines($purchase)[$this->partyAccount($buyer)]);

        $this->post(route('business.store', 'sale-voucher'), $this->sale($supplier, ['broker_id' => $buyer->id, 'brokerage' => 2]))->assertSessionHasNoErrors();
        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->completeSale($sale);
        $this->assertSame([1000.0, 0.0], $this->journalLines($sale)[$this->partyAccount($supplier)]);
        $this->assertSame([0.0, 20.0], $this->journalLines($sale)[$this->partyAccount($buyer)]);

        $this->post(route('business.store', 'cash-payment'), ['entry_date' => '2026-12-06', 'party_id' => $buyer->id, 'lines' => [['payment_method' => 'Cash', 'amount' => 600]]])->assertSessionHasNoErrors();
        $payment = BusinessEntry::where('page', 'cash-payment')->sole();
        $this->post(route('reports.day-book.toggle-posted', $payment))->assertSessionHasNoErrors();
        $this->assertSame([600.0, 0.0], $this->journalLines($payment)[$this->partyAccount($buyer)]);

        // The report filters offer the parties really used there.
        foreach (['purchase-paper' => ['parties', $buyer], 'daily-sale-paper' => ['parties', $supplier], 'cash-payment-report' => ['parties', $buyer], 'monthly-brokerage' => ['brokers', $buyer]] as $report => [$list, $party]) {
            $this->get(route('accounts.report', ['report' => $report, 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))
                ->assertOk()->assertViewHas($list, fn ($parties): bool => $parties->contains('id', $party->id));
        }
    }

    public function test_credit_limit_counts_what_we_owe_a_party_that_also_sells_to_us(): void
    {
        $party = $this->party('Buyer', 'Both Ways');
        $party->update(['credit_limit' => 500]);
        $this->stock(50);
        $this->post(route('business.store', 'sale-voucher'), $this->sale($party))->assertSessionHasNoErrors();
        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->post(route('reports.day-book.toggle-posted', $sale))->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.confirm', $sale))->assertSessionHas('confirmation_warning');

        $this->post(route('business.store', 'purchase-voucher'), ['entry_date' => '2026-12-05', 'party_id' => $party->id, 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 6, 'unit_price' => 100])->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.toggle-posted', BusinessEntry::where('page', 'purchase-voucher')->latest('id')->first()))->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.confirm', $sale))->assertSessionHasNoErrors();
        $this->assertNotNull($sale->fresh()->confirmed_at);
    }

    public function test_cheque_number_is_saved_for_bank_lines_only(): void
    {
        $buyer = $this->party('Buyer', 'Cheque Buyer');
        $voucher = ['entry_date' => '2026-12-05', 'party_id' => $buyer->id, 'lines' => [
            ['payment_method' => 'Bank', 'cheque_number' => 'CHQ-9001', 'amount' => 500],
            ['payment_method' => 'Cash', 'cheque_number' => 'IGNORED', 'amount' => 200],
            ['payment_method' => 'Bank', 'amount' => 100],
        ]];

        $this->post(route('business.store', 'cash-receipt'), $voucher)->assertSessionHasNoErrors();

        $rows = BusinessEntry::where('page', 'cash-receipt')->orderBy('id')->get();
        $this->assertSame(['CHQ-9001', null, null], $rows->pluck('cheque_number')->all());
        $this->assertSame('Cash receipt via Bank · Cheque CHQ-9001', $rows[0]->description);

        $voucher['lines'] = [['payment_method' => 'Bank', 'cheque_number' => 'CHQ-9002', 'amount' => 800]];
        $this->put(route('business.update', ['page' => 'cash-receipt', 'entry' => $rows[0]]), [...$voucher, 'voucher_number' => $rows[0]->voucher_number])->assertSessionHasNoErrors();
        $this->assertSame(['CHQ-9002'], BusinessEntry::where('page', 'cash-receipt')->pluck('cheque_number')->all());
    }

    public function test_cash_reports_filter_total_and_link_their_lines(): void
    {
        [$buyer, $supplier] = [$this->party('Buyer', 'Paying Buyer'), $this->party('Supplier', 'Paid Supplier')];
        $this->post(route('business.store', 'cash-receipt'), ['entry_date' => '2026-12-05', 'party_id' => $buyer->id, 'lines' => [
            ['payment_method' => 'Bank', 'cheque_number' => 'CHQ-1', 'amount' => 500], ['payment_method' => 'Cash', 'amount' => 200],
        ]]);
        $this->post(route('business.store', 'cash-payment'), ['entry_date' => '2026-12-06', 'party_id' => $supplier->id, 'lines' => [['payment_method' => 'Cash', 'amount' => 90]]]);
        $receipt = BusinessEntry::where('page', 'cash-receipt')->firstOrFail();
        $report = fn (string $slug, array $filters = []) => $this->get(route('accounts.report', ['report' => $slug, 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1, ...$filters]))->assertOk();

        $report('cash-receipt-report')
            ->assertViewHas('total', 700.0)
            ->assertSee(route('business.page', ['page' => 'cash-receipt', 'record' => $receipt->id]))
            ->assertSee('party_id='.$buyer->id.'&amp;', false)
            ->assertSee('account_id='.$this->roleAccount('cash_at_bank').'&amp;', false)
            ->assertSee('CHQ-1')->assertDontSee('Paid Supplier');
        $report('cash-receipt-report', ['method' => 'Bank'])->assertViewHas('total', 500.0);
        $report('cash-receipt-report', ['search' => 'CHQ-1'])->assertViewHas('total', 500.0);
        $report('cash-receipt-report', ['posted' => 'yes'])->assertViewHas('total', 0.0);
        $report('cash-receipt-report', ['from' => '2026-12-06'])->assertViewHas('total', 0.0);
        $report('cash-payment-report', ['party_id' => $supplier->id])->assertViewHas('total', 90.0)->assertDontSee('CHQ-1');
    }

    public function test_stock_report_shows_opening_in_out_and_closing_for_a_date_range(): void
    {
        $this->stock(20, '2026-11-10');
        $this->stock(5, '2026-12-10');
        $buyer = $this->party('Buyer', 'Stock Buyer');
        foreach ([['2026-11-20', 4], ['2026-12-12', 6], ['2027-01-05', 1]] as [$date, $bags]) {
            BusinessEntry::create(['page' => 'sale-voucher', 'entry_date' => $date, 'party_id' => $buyer->id, 'description' => 'Out', 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => $bags, 'amount' => 100, 'lifted' => true, 'posted' => true, 'confirmed_at' => $date]);
        }
        $period = ['report' => 'stock-report', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1];

        $this->get(route('accounts.report', $period))->assertOk()
            ->assertViewHas('stockSummary', fn ($rows): bool => [16.0, 5.0, 6.0, 15.0] === [$rows->sole()['opening'], $rows->sole()['bags_in'], $rows->sole()['bags_out'], $rows->sole()['in_stock']]);
        $this->get(route('accounts.report', [...$period, 'quality' => 'Direct 30s']))->assertOk()
            ->assertSeeInOrder(['Opening stock', '16', '10/12/2026', '21', '12/12/2026', '15'])
            ->assertDontSee('20/11/2026');
        $this->get(route('accounts.report', [...$period, 'lifted' => 'no']))->assertOk()
            ->assertSee('No stock matches these filters.');
        $this->get(route('accounts.report', 'stock-report'))->assertOk()
            ->assertSee('name="from"', false)->assertSee('name="to"', false)->assertSee('3030 · Direct 30s');
    }

    public function test_the_stock_search_shows_only_the_typed_sku_or_name(): void
    {
        foreach (['1000' => '12/ S Ulfat', '1001' => '20/ S Staple', '3720' => '52/ S Panda'] as $sku => $name) {
            BusinessEntry::create(['page' => 'purchase-voucher', 'entry_date' => '2026-12-01', 'description' => 'In', 'yarn_type' => $name, 'quality_code' => (string) $sku, 'quantity' => 10, 'amount' => 100]);
        }
        $report = fn (string $search) => $this->get(route('accounts.report', ['report' => 'stock-report', 'quality' => $search, 'to' => '2026-12-31', 'preview' => 1]))->assertOk();
        $found = fn (string $search): array => $report($search)->viewData('stockSummary')->pluck('code')->all();

        $this->assertSame(['1000', '1001', '3720'], $found(''));
        $this->assertSame(['1001'], $found('1001'));
        $this->assertSame(['1000', '1001'], $found('100'));
        $this->assertSame(['3720'], $found('panda'));
        $this->assertSame([], $found('108'));
        $this->assertSame([], $found('1008'));
        $report('1001')->assertSee('STOCK HISTORY')->assertViewHas('quality', '20/ S Staple');
        $report('108')->assertSee('No yarn quality matches “108”.');
    }

    public function test_not_lifted_lists_only_waiting_dos_and_marks_them_lifted(): void
    {
        $buyer = $this->party('Buyer', 'Lift Buyer');
        $this->stock(50);
        foreach (['DO-A', 'DO-B', 'DO-C'] as $number) {
            $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['quantity' => 5]))->assertSessionHasNoErrors();
            BusinessEntry::where('page', 'sale-voucher')->latest('id')->first()->update(['delivery_order_number' => $number]);
        }
        [$lifted, $waiting, $draft] = BusinessEntry::where('page', 'sale-voucher')->orderBy('id')->get()->all();
        $this->completeSale($lifted);
        $this->post(route('reports.day-book.toggle-posted', $waiting));
        $this->post(route('reports.day-book.confirm', $waiting))->assertSessionHasNoErrors();
        $url = route('accounts.report', ['report' => 'stock-report', 'lifted' => 'no', 'quality' => '3030', 'to' => '2026-12-31', 'preview' => 1]);
        $button = fn (BusinessEntry $entry): string => route('reports.day-book.complete', $entry);

        // The quality is listed once; its bags open the box with each party's D.O.
        $html = $this->get($url)->assertOk()->assertSee('These parties must lift them')->getContent();
        $this->assertSame(1, substr_count($html, 'data-lift-box role='));
        $this->assertSame(2, substr_count($html, 'title="Open stock history of this quality"'), 'The SKU and the name both open the history.');
        $this->assertGreaterThan(strpos($html, '<dialog class="nl-box"'), strrpos($html, 'DO-B'));
        $this->assertStringNotContainsString('DO-C', substr($html, 0, strpos($html, '<dialog class="nl-box"')));
        $this->get($url)->assertOk()->assertSee('DO-B')->assertSee('DO-C')->assertSee('Post first')
            ->assertDontSee('DO-A')->assertDontSee('Bags In')
            ->assertSee($button($waiting), false)->assertDontSee($button($draft), false);
        $this->get(route('accounts.report', ['report' => 'stock-not-lifted', 'quality' => '9999']))->assertOk()->assertDontSee('DO-B');

        $this->from($url)->post($button($waiting))->assertRedirect($url)->assertSessionHasNoErrors();
        $this->get($url)->assertSee('DO-C')->assertDontSee('DO-B');
        $this->assertTrue($waiting->fresh()->lifted);
    }

    public function test_more_bags_than_the_stock_can_be_sold_and_the_dashboard_shows_the_oversold_bags(): void
    {
        $buyer = $this->party('Buyer', 'Big Buyer');
        $this->stock(50);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Oversold');

        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['quantity' => 60]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('warning', 'Oversold: Direct 30s is sold 60 bags but only 50 are purchased, so 10 bags are oversold.');
        $this->get(route('dashboard'))->assertOk()->assertSee('10 bags oversold')
            ->assertViewHas('oversoldStock', fn ($rows): bool => [50.0, 60.0, 50.0, 10.0] === [$rows->sole()['purchased'], $rows->sole()['sold'], $rows->sole()['from_stock'], $rows->sole()['oversold']]);

        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->completeSale($sale);
        $this->assertSame([4800.0, 0.0], $this->journalLines($sale)[$this->roleAccount('cost_of_goods_sold')]);
    }

    public function test_optional_due_date_is_shown_in_the_software_but_not_on_the_printed_do(): void
    {
        $this->travelTo('2026-12-20');
        $buyer = $this->party('Buyer', 'Later Buyer');
        $this->stock(50);
        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['due_date' => '2026-12-01']))->assertSessionHasErrors('due_date');
        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['due_date' => '2027-01-15']))->assertSessionHasNoErrors();
        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer))->assertSessionHasNoErrors();
        [$sale, $withoutDueDate] = BusinessEntry::where('page', 'sale-voucher')->orderBy('id')->get()->all();
        $this->assertSame(['2027-01-15', null], [$sale->due_date->toDateString(), $withoutDueDate->due_date]);

        $period = ['from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1];
        $this->get(route('business.page', 'sale-voucher'))->assertOk()->assertSee('id="due_date"', false)->assertSee('15/01/2027')
            ->assertDontSee('data-sale-print="due_date"', false);
        $this->get(route('accounts.report', ['report' => 'day-book', ...$period]))->assertOk()->assertSee('Due 15/01/2027');
        $this->post(route('reports.day-book.toggle-posted', $sale))->assertSessionHasNoErrors();
        $this->get(route('dashboard'))->assertOk()->assertSee('15 Jan 2027');
        $this->post(route('reports.day-book.confirm', $sale))->assertSessionHasNoErrors();
        $this->get(route('accounts.report', ['report' => 'daily-sale-paper', ...$period]))->assertOk()->assertSee('15/01/2027');
        $this->get(route('accounts.report', ['report' => 'selected-ledger', 'party_id' => $buyer->id, ...$period]))->assertOk()->assertSee('Due 15/01/2027');
        $this->get(route('accounts.report', ['report' => 'recovery-report', 'as_of' => '2027-01-14', 'preview' => 1]))->assertOk()->assertViewHas('recoveryTotal', 0.0);
        $this->get(route('accounts.report', ['report' => 'recovery-report', 'as_of' => '2027-01-16', 'preview' => 1]))->assertOk()->assertViewHas('recoveryTotal', 1000.0);
    }

    public function test_credit_limit_warns_on_save_and_uses_the_whole_ledger_balance(): void
    {
        config(['app.sale_do_override_pin' => null]);
        $buyer = $this->party('Buyer', 'Limited Buyer');
        $buyer->update(['credit_limit' => 1500, 'opening_balance' => 600]);
        app(ChartAccountService::class)->syncOpeningBalance($buyer);
        $this->stock(50);

        $this->get(route('business.page', 'sale-voucher'))->assertOk()
            ->assertViewHas('creditPositions', fn ($positions): bool => $positions->all() === [$buyer->id => ['limit' => 1500.0, 'balance' => 600.0]]);
        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer))->assertSessionHasNoErrors()
            ->assertSessionHas('warning', fn (string $warning): bool => str_contains($warning, 'would raise it to Rs 1,600.00, above the Rs 1,500.00 limit'));
        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->post(route('reports.day-book.toggle-posted', $sale))->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.confirm', $sale))
            ->assertSessionHas('confirmation_warning', fn (string $warning): bool => str_contains($warning, 'raise the credit limit in Add Party'));
        $this->assertNull($sale->fresh()->confirmed_at);

        $this->post(route('business.store', 'cash-receipt'), ['entry_date' => '2026-12-06', 'party_id' => $buyer->id, 'lines' => [['payment_method' => 'Cash', 'amount' => 100]]])->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.confirm', $sale))->assertSessionMissing('confirmation_warning');
        $this->assertNotNull($sale->fresh()->confirmed_at);
    }

    public function test_receivable_and_payable_reports_list_every_party_with_the_total(): void
    {
        [$buyer, $second, $supplier] = [$this->party('Buyer', 'Owes Us'), $this->party('Buyer', 'Also Owes'), $this->party('Supplier', 'We Owe')];
        foreach ([[$buyer, 700], [$second, 300], [$supplier, 450]] as [$party, $amount]) {
            $party->update(['opening_balance' => $amount]);
            app(ChartAccountService::class)->syncOpeningBalance($party);
        }

        $this->get(route('accounts.report', 'total-receivable'))->assertOk()->assertViewHas('total', 1000.0)
            ->assertSeeInOrder(['Also Owes', '300.00', 'Owes Us', '700.00', 'TOTAL RECEIVABLE', '1,000.00'])->assertDontSee('We Owe');
        $this->get(route('accounts.report', 'total-payable'))->assertOk()->assertViewHas('total', 450.0)
            ->assertSee('We Owe')->assertDontSee('Owes Us');
        $this->get(route('accounts.report', ['report' => 'total-payable', 'as_of' => now()->subYears(2)->toDateString()]))
            ->assertOk()->assertSee('We owe no party on this date.');
    }

    public function test_recovery_report_totals_each_buyer_and_everything(): void
    {
        foreach ([['First Buyer', 4, 400], ['First Buyer 2', 6, 900]] as [$name, $bags, $amount]) {
            $buyer = $this->party('Buyer', $name);
            foreach ([1, 2] as $day) {
                BusinessEntry::create(['page' => 'sale-voucher', 'entry_date' => "2026-12-0{$day}", 'party_id' => $buyer->id, 'description' => 'Sold', 'quantity' => $bags, 'unit_price' => 100, 'amount' => $amount, 'posted' => true, 'confirmed_at' => now()]);
            }
        }
        $this->get(route('accounts.report', ['report' => 'recovery-report', 'as_of' => '2026-12-31', 'preview' => 1]))->assertOk()
            ->assertSeeInOrder(['Total · First Buyer', '8.000', '800.00', '800.00', 'Total · First Buyer 2', '12.000', '1,800.00', '1,800.00', 'GRAND TOTAL', '20.000', '2,600.00', '2,600.00']);
    }

    public function test_cash_receipt_does_not_write_the_party_code(): void
    {
        $buyer = $this->party('Buyer', 'Named Buyer');
        $code = $buyer->fresh()->account_code;
        $old = ['_old_input' => ['party_id' => $buyer->id]];
        $this->withSession($old)->get(route('business.page', 'cash-receipt'))->assertOk()->assertSee('value="Named Buyer"', false)->assertSee('placeholder="Party name"', false);
        $this->withSession($old)->get(route('business.page', 'cash-payment'))->assertOk()->assertSee("value=\"{$code} · Named Buyer\"", false);
    }

    private function party(string $type, string $name): Party
    {
        $party = Party::create(['type' => $type, 'name' => $name]);
        app(ChartAccountService::class)->ensurePartyAccount($party);

        return $party->fresh();
    }

    private function stock(int $bags, string $date = '2026-12-01'): void
    {
        BusinessEntry::create(['page' => 'purchase-voucher', 'entry_date' => $date, 'description' => 'Stock', 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => $bags, 'unit_price' => 80, 'amount' => $bags * 80, 'posted' => true]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function sale(Party $buyer, array $extra = []): array
    {
        return ['entry_date' => '2026-12-05', 'party_id' => $buyer->id, 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 10, 'unit_price' => 100, ...$extra];
    }

    public function test_contract_bags_sent_received_and_left_are_counted_for_vouchers(): void
    {
        [$buyer, $supplier] = [$this->party('Buyer', 'Contract Buyer'), $this->party('Supplier', 'Contract Supplier')];
        $this->stock(50);
        $contract = ['entry_date' => '2026-12-01', 'description' => 'Contract', 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 35, 'unit_price' => 100, 'amount' => 3500];
        BusinessEntry::create([...$contract, 'page' => 'sale-contract', 'contract_number' => 'SC-0001', 'party_id' => $buyer->id]);
        BusinessEntry::create([...$contract, 'page' => 'purchase-contract', 'reference' => 'PC-0001', 'party_id' => $supplier->id]);

        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['contract_number' => 'SC-0001', 'quantity' => 5]))->assertSessionHasNoErrors();
        $bags = fn (string $page, string $list): array => collect($this->get(route('business.page', $page))->assertOk()->viewData($list)->first())->only(['quantity', 'done', 'waiting'])->all();
        $this->assertEquals(['quantity' => 35, 'done' => 0, 'waiting' => 5], $bags('sale-voucher', 'saleContractOptions'));

        $this->completeSale(BusinessEntry::where('page', 'sale-voucher')->sole());
        $this->assertEquals(['quantity' => 35, 'done' => 5, 'waiting' => 0], $bags('sale-voucher', 'saleContractOptions'));
        $ledgerRow = $this->get(route('business.page', 'sale-contract'))->assertOk()->assertSee('Open')->viewData('entries')->sole();
        $this->assertEquals([5, 30], [$ledgerRow->issued_quantity, $ledgerRow->remaining_quantity]);

        $this->post(route('business.store', 'purchase-voucher'), ['entry_date' => '2026-12-05', 'contract_number' => 'PC-0001', 'quantity' => 12, 'unit_price' => 100])->assertSessionHasNoErrors();
        $this->assertEquals(['quantity' => 35, 'done' => 12], $bags('purchase-voucher', 'purchaseContractOptions'));
        $contractRow = $this->get(route('business.page', 'purchase-contract'))->assertOk()->assertSee('Open')->viewData('entries')->sole();
        $this->assertEquals([12, 23], [$contractRow->received_quantity, $contractRow->remaining_quantity]);
    }

    public function test_recovery_report_shows_late_days_as_a_whole_number(): void
    {
        $this->travelTo('2026-12-28 15:45:00');
        $buyer = $this->party('Buyer', 'Late Buyer');
        BusinessEntry::create(['page' => 'sale-voucher', 'entry_date' => '2026-12-23', 'due_date' => '2026-12-23', 'party_id' => $buyer->id, 'description' => 'Late sale', 'quantity' => 1, 'unit_price' => 100, 'amount' => 100, 'confirmed_at' => now()]);

        $rows = $this->get(route('accounts.report', ['report' => 'recovery-report', 'preview' => 1]))
            ->assertOk()->assertSee('Late Buyer')->assertSee('<td class="num">5</td>', false);
        $rows->assertDontSee('<td class="num">5.', false);
    }

    public function test_recovery_report_shows_total_receivable_and_payable_from_the_party_ledgers(): void
    {
        [$buyer, $supplier, $invoiceFirm] = [$this->party('Buyer', 'Owing Buyer'), $this->party('Supplier', 'Owed Supplier'), $this->party('Supplier', 'Invoice Firm')];
        $this->post(route('business.store', 'purchase-voucher'), ['entry_date' => '2026-12-05', 'party_id' => $supplier->id, 'invoice_party_id' => $invoiceFirm->id, 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 20, 'unit_price' => 80])->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.toggle-posted', BusinessEntry::where('page', 'purchase-voucher')->sole()))->assertSessionHasNoErrors();
        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer))->assertSessionHasNoErrors();
        $report = fn (string $asOf) => $this->get(route('accounts.report', ['report' => 'recovery-report', 'as_of' => $asOf, 'preview' => 1]))->assertOk();

        // A sale counts once it is confirmed; the party named on the invoice is not owed a second time.
        $report('2026-12-31')->assertViewHas('totalReceivable', 0.0)->assertViewHas('totalPayable', 1600.0);
        $this->completeSale(BusinessEntry::where('page', 'sale-voucher')->sole());
        $report('2026-12-31')->assertViewHas('totalReceivable', 1000.0)->assertViewHas('totalPayable', 1600.0)
            ->assertSeeInOrder(['Total Receivable', 'Rs 1,000.00', 'Total Payable', 'Rs 1,600.00']);
        $report('2026-12-01')->assertViewHas('totalReceivable', 0.0)->assertViewHas('totalPayable', 0.0);

        $summary = collect($this->get(route('accounts.report', ['report' => 'ledger-summary', 'to' => '2026-12-31']))->assertOk()->viewData('partyRows'));
        $this->assertEquals([1000, 1600], [$summary->sum('debit'), $summary->sum('credit')]);

        // The invoice party still has its own account in the trial balance.
        $this->get(route('accounts.report', ['report' => 'trial-balance', 'to' => '2026-12-31', 'preview' => 1]))->assertOk()->assertSee('Invoice Firm');
    }

    public function test_posted_delivery_order_can_be_edited_and_deleted_from_dashboard_until_confirmed(): void
    {
        $buyer = $this->party('Buyer', 'Dashboard Buyer');
        $this->stock(50);
        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['quantity' => 5]))->assertSessionHasNoErrors();
        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();
        $dashboard = route('dashboard');
        $editUrl = e(route('business.page', ['page' => 'sale-voucher', 'record' => $sale->id, 'edit' => 1]));
        $destroyUrl = route('business.destroy', ['page' => 'sale-voucher', 'entry' => $sale]);

        // Before posting it waits in the Day Book table, not in the confirmation list.
        $this->get($dashboard)->assertOk()->assertDontSee('id="do-confirmations"', false)->assertDontSee(route('reports.day-book.confirm', $sale), false)
            ->assertSeeInOrder(['id="dashboard-day-book"', route('reports.day-book.toggle-posted', $sale), $editUrl, $destroyUrl], false);

        $this->post(route('reports.day-book.toggle-posted', $sale))->assertSessionHasNoErrors();
        $this->get($dashboard)->assertOk()
            ->assertSeeInOrder([route('reports.day-book.confirm', $sale), $editUrl, $destroyUrl], false);

        $this->put(route('business.update', ['page' => 'sale-voucher', 'entry' => $sale]), $this->sale($buyer, [
            'quantity' => 7, 'voucher_number' => $sale->voucher_number, 'delivery_order_number' => $sale->delivery_order_number,
        ]))->assertSessionHasNoErrors();
        $this->assertEquals([7, true], [$sale->fresh()->quantity, $sale->fresh()->posted]);
        $this->get($dashboard)->assertOk()->assertSee($editUrl, false);

        $this->from($dashboard)->delete($destroyUrl, ['return' => 'back'])->assertRedirect($dashboard)->assertSessionHas('success', 'Entry deleted.');
        $this->assertModelMissing($sale);

        $this->post(route('business.store', 'sale-voucher'), $this->sale($buyer, ['quantity' => 5]))->assertSessionHasNoErrors();
        $confirmed = BusinessEntry::where('page', 'sale-voucher')->sole();
        $this->completeSale($confirmed);
        $lockedUrl = route('business.destroy', ['page' => 'sale-voucher', 'entry' => $confirmed]);
        $this->get($dashboard)->assertOk()->assertDontSee($lockedUrl, false);
        $this->delete($lockedUrl)->assertForbidden();
    }

    private function completeSale(BusinessEntry $sale): void
    {
        $this->post(route('reports.day-book.toggle-posted', $sale))->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.confirm', $sale))->assertSessionHasNoErrors();
        $this->post(route('reports.day-book.complete', $sale))->assertSessionHasNoErrors();
        $this->assertTrue($sale->fresh()->lifted);
    }

    /**
     * @return array<int, array{float, float}>
     */
    private function journalLines(BusinessEntry $entry): array
    {
        $lines = JournalEntry::where('source_business_entry_id', $entry->id)->sole()->lines;
        $this->assertEqualsWithDelta((float) $lines->sum('debit'), (float) $lines->sum('credit'), 0.001);

        return $lines->mapWithKeys(fn ($line): array => [$line->chart_account_id => [(float) $line->debit, (float) $line->credit]])->all();
    }

    private function partyAccount(Party $party): int
    {
        return (int) ChartAccount::where('party_id', $party->id)->value('id');
    }

    private function roleAccount(string $role): int
    {
        return (int) ChartAccount::where('posting_role', $role)->value('id');
    }
}
