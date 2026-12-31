<?php

namespace Tests\Feature;

use App\Accounting\ChartAccountService;
use App\Accounting\JournalPostingService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_voucher_numbers_are_prefilled_for_all_voucher_pages(): void
    {
        $pages = [
            'cash-payment' => 'CP-0001',
            'cash-receipt' => 'CR-0001',
            'purchase-voucher' => 'PV-0001',
            'sale-voucher' => 'SV-0001',
        ];

        foreach ($pages as $page => $voucherNumber) {
            $response = $this->get(route('business.page', $page));

            $response->assertOk();
            $response->assertSee('value="'.$voucherNumber.'"', false);
            $response->assertSee('readonly', false);
        }
    }

    public function test_voucher_numbers_continue_the_existing_page_sequence(): void
    {
        foreach ([
            'cash-payment' => 'CP-0005',
            'cash-receipt' => 'CR-0005',
            'purchase-voucher' => 'PV-0005',
            'sale-voucher' => 'SV-0005',
        ] as $page => $voucherNumber) {
            BusinessEntry::create([
                'page' => $page,
                'voucher_number' => $voucherNumber,
                'entry_date' => '2026-12-18',
                'description' => 'Test voucher',
                'amount' => 0,
                'delivery_order_number' => $page === 'sale-voucher' ? 'DO-0005' : null,
            ]);
        }

        foreach ([
            'cash-payment' => 'CP-0006',
            'cash-receipt' => 'CR-0006',
            'purchase-voucher' => 'PV-0006',
            'sale-voucher' => 'SV-0006',
        ] as $page => $voucherNumber) {
            $response = $this->get(route('business.page', $page));

            $response->assertOk();
            $response->assertSee('value="'.$voucherNumber.'"', false);
            if ($page === 'sale-voucher') {
                $response->assertSee('value="DO-0006"', false);
            }
        }
    }

    public function test_cash_payment_form_uses_party_search_and_payment_method_split(): void
    {
        $response = $this->get(route('business.page', 'cash-payment'));

        $response->assertOk();
        $response->assertSee('id="cash-party-search"', false);
        $response->assertSee('aria-autocomplete="list"', false);
        $response->assertSee('id="cash-party-options"', false);
        $response->assertSee('id="pqa-dialog"', false);
        $response->assertSee('js/searchable-select.js', false);
        $response->assertDontSee('name="preferred_account_code"', false);
        $response->assertDontSee('list="cash-party-list"', false);
        $response->assertSee('name="party_id"', false);
        $response->assertDontSee('id="cash-id"', false);
        $response->assertSee('Bank', false);
        $response->assertDontSee('Cheque on Hand', false);
        $response->assertSee('Debit (automatic)', false);
        $response->assertSee('Credit (automatic)', false);
    }

    public function test_business_party_selectors_only_show_active_ledgers_in_their_configured_ranges(): void
    {
        $accounts = app(ChartAccountService::class);
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Eligible Selector Buyer']);
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Eligible Selector Supplier']);
        $broker = Party::create(['type' => 'Broker', 'name' => 'Eligible Selector Broker']);
        $inactiveSupplier = Party::create(['type' => 'Supplier', 'name' => 'Inactive Selector Supplier']);
        $outOfRangeBuyer = Party::create(['type' => 'Buyer', 'name' => 'Out Of Range Selector Buyer']);
        $inactiveAccount = $accounts->ensurePartyAccount($inactiveSupplier);
        $accounts->ensurePartyAccount($buyer);
        $accounts->ensurePartyAccount($supplier);
        $accounts->ensurePartyAccount($broker);
        $buyerControl = ChartAccount::query()->where('party_type', 'Buyer')->firstOrFail();
        ChartAccount::query()->create([
            'code' => '1401',
            'name' => $outOfRangeBuyer->name,
            'category' => $buyerControl->category,
            'normal_balance' => $buyerControl->normal_balance,
            'parent_id' => $buyerControl->id,
            'party_id' => $outOfRangeBuyer->id,
            'is_active' => true,
            'is_system' => true,
        ]);
        $inactiveAccount->update(['is_active' => false]);

        $cashPayment = $this->get(route('business.page', 'cash-payment'));
        $saleVoucher = $this->get(route('business.page', 'sale-voucher'));
        $purchaseVoucher = $this->get(route('business.page', 'purchase-voucher'));

        $cashPayment->assertOk()
            ->assertSee('Eligible Selector Supplier')
            ->assertSee('Eligible Selector Broker')
            ->assertSee('Eligible Selector Buyer')
            ->assertDontSee('Inactive Selector Supplier');
        $saleVoucher->assertOk()
            ->assertSee('Eligible Selector Buyer')
            ->assertDontSee('Out Of Range Selector Buyer')
            // Every party is offered; the box's usual type comes first.
            ->assertViewHas('buyers', fn ($buyers): bool => $buyers->pluck('name')->take(3)->all() === ['Eligible Selector Buyer', 'Eligible Selector Broker', 'Eligible Selector Supplier'])
            ->assertViewHas('invoiceParties', fn ($parties): bool => $parties->whereIn('type', ['Buyer', 'Supplier', 'Broker'])->count() === 3)
            ->assertSee('Eligible Selector Broker');
        $purchaseVoucher->assertOk()
            ->assertSee('Eligible Selector Supplier')
            ->assertSee('Eligible Selector Broker')
            ->assertViewHas('suppliers', fn ($suppliers): bool => $suppliers->pluck('name')->take(3)->all() === ['Eligible Selector Supplier', 'Eligible Selector Broker', 'Eligible Selector Buyer'])
            ->assertDontSee('Inactive Selector Supplier');
    }

    public function test_cash_receipt_form_uses_the_same_party_and_method_split_layout(): void
    {
        $response = $this->get(route('business.page', 'cash-receipt'));

        $response->assertOk();
        $response->assertSee('id="cash-party-search"', false);
        $response->assertSee('aria-autocomplete="list"', false);
        $response->assertSee('name="party_id"', false);
        $response->assertSee('id="pqa-dialog"', false);
        $response->assertSee('Receipt Methods', false);
        $response->assertSee('Add Receipt Method', false);
        $response->assertDontSee('id="cash-id"', false);
        $response->assertSee('Bank', false);
        $response->assertDontSee('Cheque on Hand', false);
    }

    public function test_sale_voucher_form_uses_contract_and_buyer_search_with_locked_contract_details(): void
    {
        [$contract] = $this->createSaleContractWithStock();
        $broker = Party::create([
            'type' => 'Broker',
            'name' => 'Sale Contract Broker',
        ]);
        $contract->update(['broker_id' => $broker->id]);

        $response = $this->get(route('business.page', 'sale-voucher'));

        $response->assertOk();
        $response->assertSee('id="contract-search"', false);
        $response->assertSee('aria-controls="contract-options"', false);
        $response->assertSee('id="buyer-search"', false);
        $response->assertSee('aria-controls="buyer-options"', false);
        $response->assertSee('name="contract_number"', false);
        $response->assertSee('name="party_id"', false);
        $response->assertSee('name="invoice_name"', false);
        $response->assertSee('name="inventory_number"', false);
        $response->assertSee('name="sold_to"', false);
        $response->assertSee('id="sale-print-sheet"', false);
        $response->assertSee('(Party Copy)', false);
        $response->assertDontSee('Godown Copy', false);
        $response->assertSeeInOrder(['(Party Copy)', 'data-sale-print="address"', 'data-sale-print="remarks"', 'data-sale-print="quality"', '(Office Copy)', 'data-sale-print="address"', 'data-sale-print="remarks"', 'data-sale-print="quality"'], false);
        $response->assertSee('id="remarks" name="remarks"', false);
        $response->assertSee('(Office Copy)', false);
        $response->assertSee('data-sale-print="unit_price"', false);
        $response->assertSee('data-sale-print="amount"', false);
        $response->assertSee('id="broker-search"', false);
        $response->assertSee('id="brokerage" name="brokerage"', false);
        $response->assertSee('"broker_id":'.$broker->id.',"broker_name":"Sale Contract Broker"', false);
        $response->assertSee('id="quantity" name="quantity" type="number" step="1" min="1" inputmode="numeric" data-whole-number required', false);
        $response->assertSee('id="yarn_type" name="yarn_type" maxlength="100"', false);
        $response->assertSee('id="delivery_order_number" name="delivery_order_number" maxlength="60" required readonly value="DO-0001"', false);
        $response->assertSee('id="tax_percent" name="tax_percent"', false);
        $response->assertDontSee('id="booking_ref"', false);
        $response->assertDontSee('id="commission_account"', false);
    }

    public function test_sale_contract_form_has_searchable_broker_and_removes_duplicate_or_unneeded_fields(): void
    {
        $buyer = Party::create([
            'type' => 'Buyer',
            'name' => 'Buyer Search Example',
        ]);
        $broker = Party::create([
            'type' => 'Broker',
            'name' => 'Broker Search Example',
        ]);
        app(ChartAccountService::class)->ensurePartyAccount($buyer);
        app(ChartAccountService::class)->ensurePartyAccount($broker);

        $response = $this->get(route('business.page', 'sale-contract'));

        $response->assertOk();
        $response->assertSee('id="contract_number" name="contract_number" maxlength="60" required readonly value="SC-0001"', false);
        $response->assertSee('id="buyer-search"', false);
        $response->assertSee('aria-controls="buyer-options"', false);
        $response->assertSee('name="party_id"', false);
        $response->assertSee('Buyer Search Example');
        $response->assertSee('id="broker-search"', false);
        $response->assertSee('role="combobox"', false);
        $response->assertSee('aria-controls="broker-options"', false);
        $response->assertSee('Broker Search Example');
        $response->assertDontSee('id="reference"', false);
        $response->assertDontSee('Contract ID');
        $response->assertDontSee('sc-line-labels', false);
        $response->assertDontSee('id="tax_rate"', false);
        $response->assertDontSee('name="payment_terms"', false);
        $response->assertDontSee('Tax Rate');
        $response->assertDontSee('Payment Terms');
    }

    public function test_sale_contract_number_is_generated_and_unchangeable_on_create_and_update(): void
    {
        $buyer = Party::create([
            'type' => 'Buyer',
            'name' => 'Sale Contract Buyer',
        ]);
        $broker = Party::create([
            'type' => 'Broker',
            'name' => 'Sale Contract Broker',
        ]);
        $contractData = [
            'contract_number' => 'MANUAL-CONTRACT',
            'entry_date' => '2026-12-18',
            'party_id' => $buyer->id,
            'broker_id' => $broker->id,
            'description' => 'Cotton sale agreement',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 12,
            'unit_price' => 150,
        ];

        $this->post(route('business.store', 'sale-contract'), $contractData)
            ->assertRedirect(route('business.page', 'sale-contract'));

        $contract = BusinessEntry::where('page', 'sale-contract')->firstOrFail();
        $this->assertDatabaseHas('business_entries', [
            'id' => $contract->id,
            'contract_number' => 'SC-0001',
            'reference' => 'SC-0001',
            'broker_id' => $broker->id,
        ]);
        $this->assertDatabaseMissing('business_entries', [
            'page' => 'sale-contract',
            'contract_number' => 'MANUAL-CONTRACT',
        ]);

        $this->put(route('business.update', ['page' => 'sale-contract', 'entry' => $contract]), [
            ...$contractData,
            'contract_number' => 'SC-9999',
        ])->assertRedirect(route('business.page', 'sale-contract'));

        $this->assertDatabaseHas('business_entries', [
            'id' => $contract->id,
            'contract_number' => 'SC-0001',
            'reference' => 'SC-0001',
        ]);
        $this->get(route('business.page', 'sale-contract'))
            ->assertOk()
            ->assertSee('value="SC-0002"', false);
    }

    public function test_purchase_contract_form_generates_number_and_searches_supplier_and_broker(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Searchable Contract Supplier']);
        $broker = Party::create(['type' => 'Broker', 'name' => 'Searchable Contract Broker']);
        app(ChartAccountService::class)->ensurePartyAccount($supplier);
        app(ChartAccountService::class)->ensurePartyAccount($broker);

        $response = $this->get(route('business.page', 'purchase-contract'));

        $response->assertOk();
        $response->assertSee('id="reference" name="reference" maxlength="100" required readonly value="PC-0001"', false);
        $response->assertSee('id="supplier-search" role="combobox"', false);
        $response->assertSee('aria-controls="supplier-options"', false);
        $response->assertSee('id="broker-search" role="combobox"', false);
        $response->assertSee('aria-controls="broker-options"', false);
        $response->assertSee('Searchable Contract Supplier');
        $response->assertSee('Searchable Contract Broker');
        $response->assertSee('id="quality_code" name="quality_code"', false);
        $response->assertViewHas('suppliers', fn ($suppliers): bool => $suppliers->contains('id', $supplier->id));
        $response->assertViewHas('brokers', fn ($brokers): bool => $brokers->contains('id', $broker->id));
    }

    public function test_purchase_contract_number_is_generated_on_create_and_immutable_on_update(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Purchase Contract Supplier']);
        $broker = Party::create(['type' => 'Broker', 'name' => 'Purchase Contract Broker']);
        $contractData = [
            'reference' => 'MANUAL-PC',
            'entry_date' => '2026-12-18',
            'party_id' => $supplier->id,
            'broker_id' => $broker->id,
            'description' => 'Cotton purchase agreement',
            'yarn_type' => 'Cotton 30s',
            'quality_code' => '1030',
            'quantity' => 12,
            'unit_price' => 125,
        ];

        $this->post(route('business.store', 'purchase-contract'), $contractData)
            ->assertRedirect(route('business.page', 'purchase-contract'));

        $contract = BusinessEntry::where('page', 'purchase-contract')->firstOrFail();
        $this->assertDatabaseHas('business_entries', [
            'id' => $contract->id,
            'reference' => 'PC-0001',
            'quality_code' => '1030',
            'amount' => 1500,
        ]);
        $this->assertDatabaseMissing('business_entries', [
            'page' => 'purchase-contract',
            'reference' => 'MANUAL-PC',
        ]);

        $this->put(route('business.update', ['page' => 'purchase-contract', 'entry' => $contract]), [
            ...$contractData,
            'reference' => 'PC-9999',
            'quantity' => 10,
        ])->assertRedirect(route('business.page', 'purchase-contract'));

        $this->assertDatabaseHas('business_entries', [
            'id' => $contract->id,
            'reference' => 'PC-0001',
            'quantity' => 10,
            'amount' => 1250,
        ]);
        $this->get(route('business.page', 'purchase-contract'))
            ->assertOk()
            ->assertSee('value="PC-0002"', false);
    }

    public function test_purchase_voucher_store_generates_the_number_server_side(): void
    {
        $supplier = Party::create([
            'type' => 'Supplier',
            'name' => 'Test Supplier',
        ]);

        $response = $this->post(route('business.store', 'purchase-voucher'), [
            'voucher_number' => 'MANUAL-NUMBER',
            'entry_date' => '2026-12-18',
            'party_id' => $supplier->id,
            'description' => 'Test purchase',
            'quantity' => 10,
            'unit_price' => 100,
        ]);

        $response->assertRedirect(route('business.page', 'purchase-voucher'));
        $this->assertDatabaseHas('business_entries', [
            'page' => 'purchase-voucher',
            'voucher_number' => 'PV-0001',
        ]);
        $this->assertDatabaseMissing('business_entries', [
            'page' => 'purchase-voucher',
            'voucher_number' => 'MANUAL-NUMBER',
        ]);
    }

    public function test_purchase_voucher_needs_a_supplier_unless_a_contract_gives_it(): void
    {
        $purchase = ['entry_date' => '2026-12-18', 'yarn_type' => 'Cotton 30s', 'quantity' => 10, 'unit_price' => 100];
        $this->post(route('business.store', 'purchase-voucher'), $purchase)
            ->assertSessionHasErrors(['party_id' => 'Choose the supplier first.']);
        $this->assertDatabaseCount('business_entries', 0);

        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Contract Supplier']);
        BusinessEntry::create(['page' => 'purchase-contract', 'reference' => 'PC-0001', 'party_id' => $supplier->id, 'description' => 'Contract', ...$purchase]);
        $this->post(route('business.store', 'purchase-voucher'), [...$purchase, 'contract_number' => 'PC-0001'])->assertSessionHasNoErrors();
        $this->assertSame($supplier->id, BusinessEntry::where('page', 'purchase-voucher')->sole()->party_id);

        $this->get(route('business.page', 'purchase-voucher'))->assertOk()
            ->assertSeeInOrder(['Supplier *', 'Purchase Contract (optional)', 'Broker (optional)']);
    }

    public function test_purchase_voucher_form_loads_contract_details_and_exposes_invoice_fields(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Contract Supplier']);
        $broker = Party::create(['type' => 'Broker', 'name' => 'Contract Broker']);
        BusinessEntry::create([
            'page' => 'purchase-contract',
            'entry_date' => '2026-12-17',
            'reference' => 'PC-2026-001',
            'party_id' => $supplier->id,
            'broker_id' => $broker->id,
            'description' => 'Cotton purchase agreement',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 12,
            'unit_price' => 125,
            'amount' => 1500,
            'notes' => 'Deliver in two lots',
        ]);

        $response = $this->get(route('business.page', 'purchase-voucher'));

        $response->assertOk();
        $response->assertSee('Invoice Date *');
        $response->assertSee('Invoice Number');
        $response->assertSee('Received Quantity *');
        $response->assertSee('Amount');
        $response->assertSee('Record the supplier invoice and quantity received.');
        $response->assertSee('Given automatically.');
        $response->assertSee('Quantity × rate, plus tax if any.');
        $response->assertSee('id="contract_number" name="contract_number"', false);
        $response->assertSee('id="contract-search" role="combobox"', false);
        $response->assertSee('aria-controls="contract-options"', false);
        $response->assertSee('id="supplier-search" role="combobox"', false);
        $response->assertSee('aria-controls="supplier-options"', false);
        $response->assertSee('id="broker-search" role="combobox"', false);
        $response->assertSee('id="tax_percent" name="tax_percent"', false);
        $response->assertSee('<input type="hidden" id="broker_id" name="broker_id"', false);
        $response->assertSee('PC-2026-001');
        $response->assertSee('"party_name":"Contract Supplier"', false);
        $response->assertSee('"number":"PC-2026-001","date":"2026-12-17"', false);
        $response->assertSee('"broker_id":'.$broker->id, false);
        $response->assertSee('"notes":"Deliver in two lots"', false);
        $response->assertDontSee('id="due_date"', false);
        $response->assertDontSee('id="commission_account"', false);
        $response->assertDontSee('id="commission_pb"', false);
        $response->assertDontSee('id="invoice_sale_date"', false);
        $response->assertDontSee('id="invoice_rate_percent"', false);
        $response->assertDontSee('id="it_amount"', false);
        $response->assertDontSee('id="it_received_amount"', false);
        $response->assertDontSee('id="invoice_rate"', false);
        $response->assertDontSee('id="invoice_received_amount"', false);
        $response->assertDontSee('id="bilty_amount"', false);
        $response->assertDontSee('id="tax_rate"', false);
        $response->assertDontSee('id="sales_tax_display"', false);
        $response->assertDontSee('id="freight"', false);
        $response->assertDontSee('id="invoice_sold"', false);
        $response->assertDontSee('class="pv-line-labels"', false);
    }

    public function test_purchase_voucher_applies_selected_contract_details_but_keeps_received_quantity(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Contract Supplier']);
        $otherSupplier = Party::create(['type' => 'Supplier', 'name' => 'Other Supplier']);
        $broker = Party::create(['type' => 'Broker', 'name' => 'Contract Broker']);
        BusinessEntry::create([
            'page' => 'purchase-contract',
            'entry_date' => '2026-12-17',
            'reference' => 'PC-2026-001',
            'party_id' => $supplier->id,
            'broker_id' => $broker->id,
            'description' => 'Cotton purchase agreement',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 12,
            'unit_price' => 125,
            'amount' => 1500,
            'notes' => 'Deliver in two lots',
        ]);

        $response = $this->post(route('business.store', 'purchase-voucher'), [
            'entry_date' => '2026-12-18',
            'contract_number' => 'PC-2026-001',
            'party_id' => $otherSupplier->id,
            'broker_id' => null,
            'description' => 'Wrong description',
            'yarn_type' => 'Wrong quality',
            'quantity' => 3,
            'unit_price' => 999,
            'inventory_number' => 'INV-2026-001',
            'notes' => 'Wrong notes',
        ]);

        $response->assertRedirect(route('business.page', 'purchase-voucher'));
        $this->assertDatabaseHas('business_entries', [
            'page' => 'purchase-voucher',
            'voucher_number' => 'PV-0001',
            'entry_date' => '2026-12-18 00:00:00',
            'contract_number' => 'PC-2026-001',
            'party_id' => $supplier->id,
            'broker_id' => $broker->id,
            'description' => 'Cotton purchase agreement',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 3,
            'unit_price' => 125,
            'inventory_number' => 'INV-2026-001',
            'amount' => 375,
            'notes' => 'Deliver in two lots',
        ]);
    }

    public function test_purchase_voucher_rejects_an_unknown_contract(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Test Supplier']);

        $response = $this->post(route('business.store', 'purchase-voucher'), [
            'entry_date' => '2026-12-18',
            'contract_number' => 'PC-MISSING',
            'party_id' => $supplier->id,
            'description' => 'Test purchase',
            'quantity' => 1,
            'unit_price' => 100,
        ]);

        $response->assertSessionHasErrors('contract_number');
        $this->assertDatabaseMissing('business_entries', [
            'page' => 'purchase-voucher',
            'contract_number' => 'PC-MISSING',
        ]);
    }

    public function test_cash_payment_store_generates_the_number_server_side(): void
    {
        $party = Party::create([
            'type' => 'Supplier',
            'name' => 'Test Account',
        ]);

        $response = $this->post(route('business.store', 'cash-payment'), [
            'voucher_number' => 'MANUAL-NUMBER',
            'entry_date' => '2026-12-18',
            'party_id' => $party->id,
            'notes' => 'Supplier settlement',
            'lines' => [
                [
                    'payment_method' => 'Bank',
                    'amount' => 250,
                ],
                [
                    'payment_method' => 'Cash',
                    'amount' => 175,
                ],
            ],
        ]);

        $response->assertRedirect(route('business.page', 'cash-payment'));
        $this->assertDatabaseHas('business_entries', [
            'page' => 'cash-payment',
            'voucher_number' => 'CP-0001',
            'party_id' => $party->id,
            'payment_method' => 'Bank',
            'amount' => 250,
        ]);
        $this->assertDatabaseHas('business_entries', [
            'page' => 'cash-payment',
            'voucher_number' => 'CP-0001',
            'party_id' => $party->id,
            'payment_method' => 'Cash',
            'amount' => 175,
        ]);
        $this->assertDatabaseMissing('business_entries', [
            'page' => 'cash-payment',
            'voucher_number' => 'MANUAL-NUMBER',
        ]);
    }

    public function test_cash_payment_and_receipt_do_not_accept_cheque_on_hand(): void
    {
        foreach (['cash-payment' => 'Supplier', 'cash-receipt' => 'Buyer'] as $page => $partyType) {
            $party = Party::create(['type' => $partyType, 'name' => 'Test '.$partyType]);

            $this->post(route('business.store', $page), [
                'entry_date' => '2026-12-18',
                'party_id' => $party->id,
                'lines' => [['payment_method' => 'Cheque on Hand', 'amount' => 175]],
            ])->assertSessionHasErrors('lines.0.payment_method');
        }
        $this->assertDatabaseCount('business_entries', 0);
    }

    public function test_cash_payment_requires_an_existing_party(): void
    {
        $response = $this->post(route('business.store', 'cash-payment'), [
            'entry_date' => '2026-12-18',
            'lines' => [
                [
                    'payment_method' => 'Cash',
                    'amount' => 250,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('party_id');
        $this->assertDatabaseCount('business_entries', 0);
    }

    public function test_cash_receipt_store_splits_methods_for_one_party(): void
    {
        $party = Party::create([
            'type' => 'Buyer',
            'name' => 'Test Buyer',
        ]);

        $response = $this->post(route('business.store', 'cash-receipt'), [
            'entry_date' => '2026-12-18',
            'party_id' => $party->id,
            'notes' => 'Buyer collection',
            'lines' => [
                [
                    'payment_method' => 'Bank',
                    'amount' => 300,
                ],
                [
                    'payment_method' => 'Cash',
                    'amount' => 125,
                ],
            ],
        ]);

        $response->assertRedirect(route('business.page', 'cash-receipt'));
        $this->assertDatabaseHas('business_entries', [
            'page' => 'cash-receipt',
            'voucher_number' => 'CR-0001',
            'party_id' => $party->id,
            'payment_method' => 'Bank',
            'amount' => 300,
        ]);
        $this->assertDatabaseHas('business_entries', [
            'page' => 'cash-receipt',
            'voucher_number' => 'CR-0001',
            'party_id' => $party->id,
            'payment_method' => 'Cash',
            'amount' => 125,
        ]);
    }

    public function test_sale_voucher_store_keeps_invoice_details_and_uses_contract_details_without_tax(): void
    {
        [$contract, $buyer] = $this->createSaleContractWithStock();
        Party::create(['type' => 'Supplier', 'name' => 'Customer Company']);

        $response = $this->post(route('business.store', 'sale-voucher'), [
            'entry_date' => '2026-12-18',
            'contract_number' => $contract->contract_number,
            'delivery_order_number' => 'MANUAL-DO',
            'party_id' => $buyer->id,
            'description' => $contract->description,
            'quality_code' => $contract->quality_code,
            'yarn_type' => $contract->yarn_type,
            'quantity' => $contract->quantity,
            'unit_price' => $contract->unit_price,
            'invoice_name' => 'Invoice Office',
            'inventory_number' => 'INV-2048',
            'sold_to' => 'Customer Company',
            'entry_type' => 'Outward',
        ]);

        $response->assertRedirect(route('business.page', 'sale-voucher'));
        $this->assertDatabaseHas('business_entries', [
            'page' => 'sale-voucher',
            'voucher_number' => 'SV-0001',
            'contract_number' => $contract->contract_number,
            'delivery_order_number' => 'DO-0001',
            'party_id' => $buyer->id,
            'quantity' => 10,
            'quality_code' => '1030',
            'yarn_type' => 'Cotton 30s',
            'unit_price' => 100,
            'amount' => 1000,
            'sales_tax' => 0,
            'tax_percent' => 0,
            'broker_id' => null,
            'booking_ref' => null,
            'inventory_number' => 'INV-2048',
            'commission_account' => null,
            'invoice_name' => 'Invoice Office',
            'sold_to' => 'Customer Company',
        ]);
        $this->assertDatabaseMissing('business_entries', [
            'page' => 'sale-voucher',
            'delivery_order_number' => 'MANUAL-DO',
        ]);
    }

    public function test_sale_voucher_store_accepts_an_editable_quantity_for_contract(): void
    {
        [$contract, $buyer] = $this->createSaleContractWithStock();

        $response = $this->post(route('business.store', 'sale-voucher'), [
            'entry_date' => '2026-12-18',
            'contract_number' => $contract->contract_number,
            'delivery_order_number' => 'DO-0002',
            'party_id' => $buyer->id,
            'description' => $contract->description,
            'quality_code' => $contract->quality_code,
            'yarn_type' => $contract->yarn_type,
            'quantity' => 9,
            'unit_price' => $contract->unit_price,
            'entry_type' => 'Outward',
        ]);

        $response->assertRedirect(route('business.page', 'sale-voucher'));
        $this->assertDatabaseHas('business_entries', [
            'page' => 'sale-voucher',
            'contract_number' => $contract->contract_number,
            'quantity' => 9,
        ]);
    }

    public function test_sale_voucher_store_rejects_quality_that_does_not_match_contract(): void
    {
        [$contract, $buyer] = $this->createSaleContractWithStock();

        $response = $this->post(route('business.store', 'sale-voucher'), [
            'entry_date' => '2026-12-18',
            'contract_number' => $contract->contract_number,
            'delivery_order_number' => 'DO-0003',
            'party_id' => $buyer->id,
            'description' => $contract->description,
            'quality_code' => $contract->quality_code,
            'yarn_type' => 'Cotton 40s',
            'quantity' => $contract->quantity,
            'unit_price' => $contract->unit_price,
            'entry_type' => 'Outward',
        ]);

        $response->assertSessionHasErrors('yarn_type');
        $this->assertDatabaseCount('business_entries', 2);
    }

    public function test_sale_do_is_posted_in_the_day_book_then_confirmed_on_the_dashboard(): void
    {
        [$contract, $buyer] = $this->createSaleContractWithStock();
        $date = now()->toDateString();

        $this->post(route('business.store', 'sale-voucher'), [
            'entry_date' => $date,
            'contract_number' => $contract->contract_number,
            'party_id' => $buyer->id,
            'description' => $contract->description,
            'quality_code' => $contract->quality_code,
            'yarn_type' => $contract->yarn_type,
            'quantity' => $contract->quantity,
            'unit_price' => $contract->unit_price,
            'lifted' => 1,
        ])->assertRedirect(route('business.page', 'sale-voucher'));

        $entry = BusinessEntry::where('page', 'sale-voucher')->firstOrFail();
        $this->assertDatabaseHas('business_entries', [
            'id' => $entry->id,
            'confirmed_at' => null,
            'posted' => false,
            'lifted' => false,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Awaiting Confirmation')
            ->assertSee('1 unposted in Day Book');

        $dayBookUrl = route('accounts.report', [
            'report' => 'day-book',
            'from' => $date,
            'to' => $date,
            'transaction' => 'sale-voucher',
            'posted' => 'no',
            'preview' => 1,
        ]);
        $this->assertSame(1, BusinessEntry::query()
            ->where('page', 'sale-voucher')
            ->whereDate('entry_date', $date)
            ->where('posted', false)
            ->count());
        $dayBook = $this->get($dayBookUrl);
        $dayBook->assertOk()
            ->assertViewHas('transaction', 'sale-voucher')
            ->assertViewHas('posted', 'no')
            ->assertViewHas('from', fn ($from) => $from->toDateString() === $date)
            ->assertViewHas('to', fn ($to) => $to->toDateString() === $date)
            ->assertViewHas('dayEntries', fn ($entries) => $entries->contains('id', $entry->id))
            ->assertSee('Draft')
            ->assertSee('>Post</button>', false)
            ->assertDontSee('Confirm D.O.');

        $this->from(route('dashboard'))->post(route('reports.day-book.confirm', $entry))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors(['quantity' => 'Post this D.O. in the Day Book first, then confirm it from the Dashboard.']);
        $this->assertDatabaseHas('business_entries', ['id' => $entry->id, 'confirmed_at' => null]);

        $this->from($dayBookUrl)->post(route('reports.day-book.toggle-posted', $entry))
            ->assertRedirect($dayBookUrl)
            ->assertSessionHas('success', 'D.O. posted. Confirm it from the Dashboard to book the sale.');
        $this->assertDatabaseHas('business_entries', ['id' => $entry->id, 'posted' => true, 'confirmed_at' => null]);
        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $entry->id]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Posted D.O.s · Awaiting Confirmation')
            ->assertSee($entry->delivery_order_number)
            ->assertSee(route('reports.day-book.confirm', $entry), false);

        $this->from(route('dashboard'))->post(route('reports.day-book.confirm', $entry))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', $entry->delivery_order_number.' confirmed. The sale is booked and the D.O. is locked.');
        $this->assertDatabaseHas('business_entries', [
            'id' => $entry->id,
            'posted' => true,
            'confirmation_override' => false,
            'lifted' => false,
        ]);
        $this->assertDatabaseHas('journal_entries', ['source_business_entry_id' => $entry->id]);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Posted D.O.s · Awaiting Confirmation');
        $this->get(route('accounts.report', [
            'report' => 'day-book',
            'from' => $date,
            'to' => $date,
            'transaction' => 'sale-voucher',
            'posted' => 'yes',
            'preview' => 1,
        ]))->assertOk()->assertSee('Confirmed')->assertSee('Mark work complete')->assertSee('Locked');
    }

    public function test_sale_do_credit_limit_requires_authorized_override_and_locks_after_confirmation(): void
    {
        [$contract, $buyer] = $this->createSaleContractWithStock();
        $broker = Party::create([
            'type' => 'Broker',
            'name' => 'Test Broker',
        ]);
        $buyer->update(['credit_limit' => 500]);
        $contract->update(['broker_id' => $broker->id, 'brokerage' => 2]);
        config(['app.sale_do_override_pin' => 'authorized-pin']);
        $date = '2026-12-18';

        $this->post(route('business.store', 'sale-voucher'), [
            'entry_date' => $date,
            'contract_number' => $contract->contract_number,
            'party_id' => $buyer->id,
            'description' => $contract->description,
            'quality_code' => $contract->quality_code,
            'yarn_type' => $contract->yarn_type,
            'quantity' => $contract->quantity,
            'unit_price' => $contract->unit_price,
        ])->assertRedirect(route('business.page', 'sale-voucher'));

        $entry = BusinessEntry::where('page', 'sale-voucher')->firstOrFail();
        $dashboardUrl = route('dashboard');
        $this->post(route('reports.day-book.toggle-posted', $entry))->assertRedirect();

        $this->from($dashboardUrl)->post(route('reports.day-book.confirm', $entry))
            ->assertRedirect($dashboardUrl)
            ->assertSessionHas('confirmation_warning', 'Buyer A/C balance is Rs 0.00 and this D.O. would raise it to Rs 1,000.00, above the Rs 500.00 credit limit. Enter an authorized override PIN to continue.')
            ->assertSessionHas('confirmation_warning_entry', $entry->id);
        $this->assertDatabaseHas('business_entries', [
            'id' => $entry->id,
            'confirmed_at' => null,
            'posted' => true,
        ]);
        $this->get($dashboardUrl)
            ->assertOk()
            ->assertSee('above the Rs 500.00 credit limit.')
            ->assertSee('name="override_pin"', false);

        $this->from($dashboardUrl)->post(route('reports.day-book.confirm', $entry), [
            'override_pin' => 'wrong-pin',
        ])->assertRedirect($dashboardUrl)->assertSessionHas('confirmation_warning');
        $this->assertDatabaseHas('business_entries', [
            'id' => $entry->id,
            'confirmed_at' => null,
        ]);

        $this->from($dashboardUrl)->post(route('reports.day-book.confirm', $entry), [
            'override_pin' => 'authorized-pin',
        ])->assertRedirect($dashboardUrl);

        $this->assertDatabaseHas('business_entries', [
            'id' => $entry->id,
            'posted' => true,
            'confirmation_override' => true,
        ]);
        $this->assertNotNull($entry->fresh()->confirmed_at);

        $this->put(route('business.update', ['page' => 'sale-voucher', 'entry' => $entry]), [])
            ->assertForbidden();
        $this->delete(route('business.destroy', ['page' => 'sale-voucher', 'entry' => $entry]))
            ->assertForbidden();
        $this->post(route('reports.day-book.toggle-posted', $entry))
            ->assertSessionHasErrors('posted');

        $brokerageUrl = route('accounts.report', [
            'report' => 'monthly-brokerage',
            'from' => $date,
            'to' => $date,
            'paid' => 'all',
            'preview' => 1,
        ]);
        $this->get($brokerageUrl)
            ->assertOk()
            ->assertSee('No brokerage entries match these filters.');
        $stockUrl = route('accounts.report', [
            'report' => 'stock-report',
            'up_to' => $date,
            'preview' => 1,
        ]);
        $this->get($stockUrl)->assertOk()->assertSee('10.000');

        $this->post(route('reports.day-book.complete', $entry));
        $this->assertDatabaseHas('business_entries', [
            'id' => $entry->id,
            'lifted' => true,
        ]);
        $this->assertSame(1, BusinessEntry::query()
            ->where('page', 'sale-voucher')
            ->whereDate('entry_date', $date)
            ->whereNotNull('confirmed_at')
            ->where('lifted', true)
            ->count());
        $this->get($brokerageUrl)
            ->assertOk()
            ->assertSee('Test Broker')
            ->assertSee('DO-0001')
            ->assertSee('20.00');
        $this->get($stockUrl)->assertOk()->assertSee('0.000');
    }

    public function test_sale_voucher_without_contract_is_confirmed_from_day_book(): void
    {
        [, $buyer] = $this->createSaleContractWithStock();
        $date = '2026-12-18';

        $this->post(route('business.store', 'sale-voucher'), [
            'entry_date' => $date,
            'party_id' => $buyer->id,
            'description' => 'Direct sale without contract',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 4,
            'unit_price' => 150,
        ])->assertRedirect(route('business.page', 'sale-voucher'));

        $entry = BusinessEntry::query()->where('page', 'sale-voucher')->sole();
        $this->assertNull($entry->contract_number);
        $dayBookUrl = route('accounts.report', [
            'report' => 'day-book',
            'from' => $date,
            'to' => $date,
            'transaction' => 'sale-voucher',
            'posted' => 'no',
            'preview' => 1,
        ]);
        $this->get($dayBookUrl)->assertOk()->assertSee('Draft')->assertSee('>Post</button>', false);

        $this->from($dayBookUrl)->post(route('reports.day-book.toggle-posted', $entry))
            ->assertRedirect($dayBookUrl)
            ->assertSessionHasNoErrors();
        $this->get(route('dashboard'))->assertOk()->assertSee($entry->delivery_order_number);

        $this->post(route('reports.day-book.confirm', $entry))->assertRedirect();

        $entry->refresh();
        $this->assertNotNull($entry->confirmed_at);
        $this->assertTrue($entry->posted);
        $journal = $entry->journalEntry()->with('lines')->firstOrFail();
        $this->assertSame(600.0, (float) $journal->lines->sum('debit'));
        $this->assertSame(600.0, (float) $journal->lines->sum('credit'));

        $this->post(route('reports.day-book.complete', $entry))->assertRedirect();
        $this->assertTrue($entry->fresh()->lifted);
    }

    public function test_confirming_a_draft_cannot_over_issue_its_sale_contract(): void
    {
        [$contract, $buyer] = $this->createSaleContractWithStock();
        $draft = fn (string $number) => BusinessEntry::create([
            'page' => 'sale-voucher',
            'entry_date' => '2026-12-18',
            'voucher_number' => 'SV-'.$number,
            'delivery_order_number' => 'DO-'.$number,
            'reference' => 'DO-'.$number,
            'contract_number' => $contract->contract_number,
            'party_id' => $buyer->id,
            'description' => $contract->description,
            'yarn_type' => $contract->yarn_type,
            'quality_code' => $contract->quality_code,
            'quantity' => 8,
            'unit_price' => 100,
            'amount' => 800,
            'posted' => true,
        ]);
        $first = $draft('0001');
        $second = $draft('0002');

        $this->post(route('reports.day-book.confirm', $first))->assertRedirect();
        $this->assertNotNull($first->fresh()->confirmed_at);

        $this->from(route('accounts.report', 'day-book'))
            ->post(route('reports.day-book.confirm', $second))
            ->assertSessionHasErrors(['quantity' => 'Contract SC-0001 has only 2.000 bags remaining, but this D.O. issues 8.000 bags. Edit the D.O. quantity before confirming.']);

        $this->assertDatabaseHas('business_entries', ['id' => $second->id, 'confirmed_at' => null, 'posted' => true]);
        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $second->id]);
    }

    public function test_bags_are_whole_numbers_on_every_entry_page(): void
    {
        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-18', 'description' => 'Stock count', 'quantity' => '4.5',
        ])->assertSessionHasErrors('quantity');

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-18', 'description' => 'Stock count', 'quantity' => '4.000',
        ])->assertSessionHasNoErrors();
        $this->assertSame('4.000', BusinessEntry::query()->where('page', 'stock-inventory')->sole()->quantity);

        $this->get(route('business.page', 'stock-inventory'))
            ->assertOk()
            ->assertSee('id="quantity" name="quantity" type="number" step="1" min="0" inputmode="numeric" data-whole-number', false);
    }

    public function test_purchase_voucher_description_defaults_to_the_yarn_quality(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'No Description Supplier']);

        $this->post(route('business.store', 'purchase-voucher'), [
            'entry_date' => '2026-12-18',
            'party_id' => $supplier->id,
            'yarn_type' => 'Polyester 40s',
            'quantity' => '3',
            'unit_price' => '50',
        ])->assertSessionHasNoErrors()->assertRedirect(route('business.page', 'purchase-voucher'));

        $this->assertDatabaseHas('business_entries', [
            'page' => 'purchase-voucher',
            'description' => 'Polyester 40s',
            'amount' => 150,
        ]);
    }

    public function test_contracts_need_a_yarn_quality_but_no_description(): void
    {
        $party = Party::create(['type' => 'Supplier', 'name' => 'Optional Description Party']);
        $data = ['entry_date' => '2026-12-18', 'party_id' => $party->id, 'quantity' => 5, 'unit_price' => 100];

        foreach (['purchase-contract', 'sale-contract'] as $page) {
            $html = $this->get(route('business.page', $page))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<input[^>]*id="yarn_type"[^>]* required /', $html);
            $this->assertMatchesRegularExpression('/<input[^>]*id="quality_code"[^>]* required /', $html);
            $this->assertDoesNotMatchRegularExpression('/<input[^>]*id="description"[^>]* required /', $html);

            $this->post(route('business.store', $page), $data)
                ->assertSessionHasErrors('yarn_type')
                ->assertSessionDoesntHaveErrors('description');
            $this->assertDatabaseMissing('business_entries', ['page' => $page]);

            $this->post(route('business.store', $page), [...$data, 'description' => '', 'yarn_type' => 'Cotton 30s'])->assertSessionHasNoErrors();
            $contract = BusinessEntry::query()->where('page', $page)->sole();
            $this->assertSame(['', 'Cotton 30s', '1000'], [$contract->description, $contract->yarn_type, $contract->quality_code]);

            $this->put(route('business.update', ['page' => $page, 'entry' => $contract]), [...$data, 'yarn_type' => 'Cotton 30s', 'quality_code' => '1000', 'quantity' => 6])->assertSessionHasNoErrors();
            $this->assertSame('6.000', $contract->fresh()->quantity);
            $this->get(route('business.page', $page))->assertOk()->assertSee('Cotton 30s');
        }
    }

    public function test_trade_pages_accept_whole_bags_and_two_decimal_money_only(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Whole Bag Supplier']);
        $base = [
            'entry_date' => '2026-12-18',
            'party_id' => $supplier->id,
            'description' => 'Cotton receipt',
            'yarn_type' => 'Cotton 30s',
        ];

        $this->post(route('business.store', 'purchase-voucher'), [...$base, 'quantity' => '10.5', 'unit_price' => '100'])
            ->assertSessionHasErrors('quantity');
        $this->post(route('business.store', 'purchase-voucher'), [...$base, 'quantity' => '10', 'unit_price' => '100.255'])
            ->assertSessionHasErrors('unit_price');
        $this->post(route('business.store', 'purchase-contract'), [...$base, 'quantity' => '0', 'unit_price' => '100'])
            ->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('business_entries', 0);

        $this->post(route('business.store', 'purchase-voucher'), [...$base, 'quantity' => '10.000', 'unit_price' => '100.25'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('business.page', 'purchase-voucher'));

        $entry = BusinessEntry::query()->sole();
        $this->assertSame('10.000', $entry->quantity);
        $this->assertSame('1002.50', $entry->amount);
    }

    public function test_contract_and_voucher_pages_offer_f7_clear_and_f8_previous_records(): void
    {
        foreach (['sale-contract', 'sale-voucher', 'purchase-contract', 'purchase-voucher'] as $page) {
            $this->get(route('business.page', $page))
                ->assertOk()
                ->assertSee('window.entryHistoryEnabled=true', false)
                ->assertSee('window.entryPage=', false)
                ->assertSee('data-whole-number', false)
                ->assertSee('data-money', false);
        }
    }

    public function test_day_book_rows_offer_view_edit_and_delete_and_lock_confirmed_dos(): void
    {
        [, $buyer] = $this->createSaleContractWithStock();
        $date = '2026-12-18';
        $receipt = BusinessEntry::create([
            'page' => 'cash-receipt', 'entry_date' => $date, 'voucher_number' => 'CR-0009',
            'party_id' => $buyer->id, 'description' => 'Receipt', 'payment_method' => 'Cash', 'amount' => 40,
        ]);
        $this->post(route('reports.day-book.toggle-posted', $receipt))->assertRedirect();
        $confirmed = BusinessEntry::create([
            'page' => 'sale-voucher', 'entry_date' => $date, 'voucher_number' => 'SV-0009', 'delivery_order_number' => 'DO-0009',
            'party_id' => $buyer->id, 'description' => 'Locked sale', 'yarn_type' => 'Cotton 30s',
            'quantity' => 1, 'unit_price' => 100, 'amount' => 100, 'posted' => true, 'confirmed_at' => $date.' 09:00:00',
        ]);
        $dayBookUrl = route('accounts.report', ['report' => 'day-book', 'from' => $date, 'to' => $date, 'posted' => 'yes', 'preview' => 1]);

        $this->get($dayBookUrl)
            ->assertOk()
            ->assertSee(e(route('business.page', ['page' => 'cash-receipt', 'record' => $receipt->id, 'edit' => 1])), false)
            ->assertSee(route('business.destroy', ['page' => 'cash-receipt', 'entry' => $receipt]), false)
            ->assertSee(route('business.page', ['page' => 'sale-voucher', 'record' => $confirmed->id]), false)
            ->assertDontSee(e(route('business.page', ['page' => 'sale-voucher', 'record' => $confirmed->id, 'edit' => 1])), false)
            ->assertDontSee(route('business.destroy', ['page' => 'sale-voucher', 'entry' => $confirmed]), false)
            ->assertSee('Locked');

        $this->from($dayBookUrl)->delete(route('business.destroy', ['page' => 'cash-receipt', 'entry' => $receipt]), ['return' => 'back'])
            ->assertRedirect($dayBookUrl)
            ->assertSessionHas('success', 'Cash Receipt voucher deleted.');
        $this->assertDatabaseMissing('business_entries', ['id' => $receipt->id]);
        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $receipt->id]);
    }

    public function test_period_cannot_close_while_a_posted_do_awaits_confirmation(): void
    {
        [, $buyer] = $this->createSaleContractWithStock();
        BusinessEntry::create([
            'page' => 'sale-voucher', 'entry_date' => '2026-12-18', 'voucher_number' => 'SV-0010', 'delivery_order_number' => 'DO-0010',
            'party_id' => $buyer->id, 'description' => 'Awaiting confirmation', 'yarn_type' => 'Cotton 30s',
            'quantity' => 1, 'unit_price' => 100, 'amount' => 100, 'posted' => true,
        ]);

        $this->post(route('year-end.close'), ['from' => '2026-12-01', 'to' => '2026-12-31'])
            ->assertSessionHasErrors(['period' => 'Post or remove all unposted transactions, and confirm posted D.O.s on the Dashboard, in this period before closing it.']);
    }

    private function createSaleContractWithStock(): array
    {
        $buyer = Party::create([
            'type' => 'Buyer',
            'name' => 'Contract Buyer',
        ]);
        $supplier = Party::create([
            'type' => 'Supplier',
            'name' => 'Stock Supplier',
        ]);
        $contract = BusinessEntry::create([
            'page' => 'sale-contract',
            'entry_date' => '2026-12-18',
            'contract_number' => 'SC-0001',
            'reference' => 'SC-0001',
            'party_id' => $buyer->id,
            'entry_type' => 'Contract',
            'description' => 'Cotton 30s contract',
            'yarn_type' => 'Cotton 30s',
            'quality_code' => '1030',
            'quantity' => 10,
            'unit_price' => 100,
            'amount' => 1100,
            'tax_percent' => 10,
            'sales_tax' => 100,
        ]);
        $purchase = BusinessEntry::create([
            'page' => 'purchase-voucher',
            'entry_date' => '2026-12-18',
            'reference' => 'STOCK-REF',
            'voucher_number' => 'PV-STOCK',
            'party_id' => $supplier->id,
            'entry_type' => 'Inward',
            'description' => 'Stock receipt',
            'yarn_type' => 'Cotton 30s',
            'quantity' => 10,
            'unit_price' => 100,
            'amount' => 1000,
            'posted' => true,
        ]);
        app(JournalPostingService::class)->sync($purchase);

        return [$contract, $buyer];
    }
}
