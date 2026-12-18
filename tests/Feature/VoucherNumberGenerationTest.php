<?php

namespace Tests\Feature;

use App\Models\BusinessEntry;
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
        }
    }

    public function test_cash_payment_form_uses_party_search_and_payment_method_split(): void
    {
        $response = $this->get(route('business.page', 'cash-payment'));

        $response->assertOk();
        $response->assertSee('id="cash-party-search"', false);
        $response->assertSee('aria-autocomplete="list"', false);
        $response->assertSee('id="cash-party-options"', false);
        $response->assertDontSee('list="cash-party-list"', false);
        $response->assertSee('name="party_id"', false);
        $response->assertDontSee('id="cash-id"', false);
        $response->assertSee('Bank', false);
        $response->assertSee('Cheque on Hand', false);
        $response->assertSee('Debit (automatic)', false);
        $response->assertSee('Credit (automatic)', false);
    }

    public function test_cash_receipt_form_uses_the_same_party_and_method_split_layout(): void
    {
        $response = $this->get(route('business.page', 'cash-receipt'));

        $response->assertOk();
        $response->assertSee('id="cash-party-search"', false);
        $response->assertSee('aria-autocomplete="list"', false);
        $response->assertSee('name="party_id"', false);
        $response->assertSee('Receipt Methods', false);
        $response->assertSee('Add Receipt Method', false);
        $response->assertDontSee('id="cash-id"', false);
        $response->assertSee('Bank', false);
        $response->assertSee('Cheque on Hand', false);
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
                    'payment_method' => 'Cheque on Hand',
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
            'payment_method' => 'Cheque on Hand',
            'amount' => 175,
        ]);
        $this->assertDatabaseMissing('business_entries', [
            'page' => 'cash-payment',
            'voucher_number' => 'MANUAL-NUMBER',
        ]);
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
}
