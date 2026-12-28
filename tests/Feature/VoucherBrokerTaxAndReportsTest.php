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
        $purchase = fn (array $extra): array => ['entry_date' => '2026-12-05', 'party_id' => $supplier->id, 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 10, 'unit_price' => 100, ...$extra];

        $this->post(route('business.store', 'purchase-voucher'), $purchase(['broker_id' => $broker->id, 'tax_percent' => 10, 'invoice_name' => 'Alpha Traders', 'inventory_number' => 'INV-77', 'sold_to' => 'Beta Mills']))->assertSessionHasNoErrors();
        $this->post(route('business.store', 'purchase-voucher'), $purchase(['invoice_name' => 'Gamma Textiles']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('business_entries', ['voucher_number' => 'PV-0001', 'broker_id' => $broker->id, 'sales_tax' => 100, 'amount' => 1100, 'invoice_name' => 'Alpha Traders', 'inventory_number' => 'INV-77', 'sold_to' => 'Beta Mills']);
        foreach (['Alpha', 'INV-77', 'beta mills'] as $invoice) {
            $this->get(route('accounts.report', ['report' => 'purchase-paper', 'from' => '2026-12-01', 'to' => '2026-12-31', 'invoice' => $invoice, 'preview' => 1]))
                ->assertOk()->assertSee('PV-0001')->assertSee('Buying Broker')->assertDontSee('PV-0002');
        }
        foreach (['purchase-voucher', 'sale-voucher'] as $page) {
            $this->get(route('business.page', $page))->assertOk()
                ->assertSeeInOrder(['id="invoice-firms"', 'Alpha Traders', 'Beta Mills', 'Gamma Textiles'], false);
        }
    }

    public function test_cheque_number_is_saved_for_bank_and_cheque_lines_only(): void
    {
        $buyer = $this->party('Buyer', 'Cheque Buyer');
        $voucher = ['entry_date' => '2026-12-05', 'party_id' => $buyer->id, 'lines' => [
            ['payment_method' => 'Bank', 'cheque_number' => 'CHQ-9001', 'amount' => 500],
            ['payment_method' => 'Cash', 'cheque_number' => 'IGNORED', 'amount' => 200],
            ['payment_method' => 'Cheque on Hand', 'amount' => 100],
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

    public function test_recovery_report_shows_late_days_as_a_whole_number(): void
    {
        $this->travelTo('2026-12-28 15:45:00');
        $buyer = $this->party('Buyer', 'Late Buyer');
        BusinessEntry::create(['page' => 'sale-voucher', 'entry_date' => '2026-12-23', 'due_date' => '2026-12-23', 'party_id' => $buyer->id, 'description' => 'Late sale', 'quantity' => 1, 'unit_price' => 100, 'amount' => 100, 'confirmed_at' => now()]);

        $rows = $this->get(route('accounts.report', ['report' => 'recovery-report', 'preview' => 1]))
            ->assertOk()->assertSee('Late Buyer')->assertSee('<td class="num">5</td>', false);
        $rows->assertDontSee('<td class="num">5.', false);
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
