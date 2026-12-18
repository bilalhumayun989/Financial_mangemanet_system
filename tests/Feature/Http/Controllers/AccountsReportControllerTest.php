<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\BusinessEntry;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsReportControllerTest extends TestCase
{
    use RefreshDatabase;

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
