<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartyControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_party_creation_uses_a_preferred_code_and_advances_when_it_is_taken(): void
    {
        $firstResponse = $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'Quick Buyer One',
            'preferred_account_code' => '1135',
        ]);
        $secondResponse = $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'Quick Buyer Two',
            'preferred_account_code' => '1135',
        ]);

        $firstResponse->assertCreated()
            ->assertJsonPath('party.name', 'Quick Buyer One')
            ->assertJsonPath('party.account_code', '1135');
        $secondResponse->assertCreated()
            ->assertJsonPath('party.name', 'Quick Buyer Two')
            ->assertJsonPath('party.account_code', '1136');

        $controlAccount = ChartAccount::query()->where('party_type', 'Buyer')->firstOrFail();
        $secondParty = Party::query()->where('name', 'Quick Buyer Two')->firstOrFail();
        $this->assertDatabaseHas('chart_accounts', [
            'party_id' => $secondParty->id,
            'code' => '1136',
            'parent_id' => $controlAccount->id,
        ]);
    }

    public function test_quick_party_creation_maps_an_out_of_range_preferred_code_to_its_party_range(): void
    {
        $response = $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'Mapped Buyer',
            'preferred_account_code' => '1000',
        ]);

        $response->assertCreated()->assertJsonPath('party.account_code', '1131');
        $this->assertDatabaseHas('parties', [
            'name' => 'Mapped Buyer',
            'account_code' => '1131',
        ]);
    }

    public function test_quick_party_creation_rejects_a_malformed_preferred_code_without_creating_a_party(): void
    {
        $response = $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'Invalid Code Buyer',
            'preferred_account_code' => '113',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('preferred_account_code');
        $this->assertDatabaseMissing('parties', ['name' => 'Invalid Code Buyer']);
    }

    public function test_party_has_one_ledger_by_default_and_a_linked_broker_account_when_selected(): void
    {
        $this->post(route('parties.store'), [
            'type' => 'Buyer',
            'name' => 'Regular Buyer',
        ])->assertRedirect(route('parties.index', ['type' => 'Buyer']));

        $regularParty = Party::query()->where('name', 'Regular Buyer')->firstOrFail();
        $this->assertDatabaseCount('parties', 1);
        $this->assertDatabaseMissing('parties', ['main_party_id' => $regularParty->id]);

        $this->post(route('parties.store'), [
            'type' => 'Supplier',
            'name' => 'Selected Broker',
            'set_as_broker' => '1',
        ])->assertRedirect(route('parties.index', ['type' => 'Supplier']));

        $mainParty = Party::query()->where('name', 'Selected Broker')->firstOrFail();
        $brokerAccount = $mainParty->brokerAccount;

        $this->assertNotNull($brokerAccount);
        $this->assertSame('Broker', $brokerAccount->type);
        $this->assertSame('Selected Broker', $brokerAccount->name);
        $this->assertSame($mainParty->id, $brokerAccount->main_party_id);
        $this->assertDatabaseCount('parties', 3);
    }

    public function test_contacts_show_the_broker_checkbox_only_for_non_broker_contacts(): void
    {
        $buyerResponse = $this->get(route('parties.index', ['type' => 'Buyer']));
        $brokerResponse = $this->get(route('parties.index', ['type' => 'Broker']));

        $buyerResponse->assertOk()->assertSee('id="set_as_broker"', false);
        $brokerResponse->assertOk();
        $this->assertSame(1, preg_match('/<div\b(?=[^>]*\bid="broker-field")(?=[^>]*\shidden(?:\s|>))[^>]*>/s', $brokerResponse->getContent()));
    }

    public function test_broker_filter_shows_only_contacts_explicitly_set_as_brokers(): void
    {
        $this->post(route('parties.store'), [
            'type' => 'Buyer',
            'name' => 'Regular Buyer',
        ]);
        $this->post(route('parties.store'), [
            'type' => 'Buyer',
            'name' => 'Selected Broker',
            'set_as_broker' => '1',
        ]);

        $response = $this->get(route('parties.index', ['type' => 'Broker']));

        $response->assertOk();
        $response->assertSee('Selected Broker');
        $response->assertDontSee('Regular Buyer');
        $response->assertSee('pt-badge-broker', false);
    }

    public function test_a_broker_checkbox_cannot_create_a_second_broker_account_for_a_broker_party(): void
    {
        $this->post(route('parties.store'), [
            'type' => 'Broker',
            'name' => 'Standalone Broker',
            'set_as_broker' => '1',
        ])->assertRedirect(route('parties.index', ['type' => 'Broker']));

        $this->assertDatabaseCount('parties', 1);
        $party = Party::query()->where('name', 'Standalone Broker')->firstOrFail();
        $this->assertNull($party->brokerAccount);
    }

    public function test_broker_role_can_be_removed_before_the_commission_account_has_activity(): void
    {
        $mainParty = Party::create([
            'type' => 'Buyer',
            'name' => 'Temporary Broker',
        ]);
        $brokerAccount = $mainParty->brokerAccount()->create([
            'type' => 'Broker',
            'name' => $mainParty->name,
        ]);

        $this->put(route('parties.update', $mainParty), [
            'type' => 'Buyer',
            'name' => $mainParty->name,
        ])->assertRedirect(route('parties.index', ['type' => 'Buyer']));

        $this->assertDatabaseMissing('parties', ['id' => $brokerAccount->id]);
    }

    public function test_broker_role_cannot_be_removed_after_the_commission_account_has_activity(): void
    {
        $mainParty = Party::create([
            'type' => 'Buyer',
            'name' => 'Active Broker',
        ]);
        $brokerAccount = $mainParty->brokerAccount()->create([
            'type' => 'Broker',
            'name' => $mainParty->name,
        ]);
        BusinessEntry::create([
            'page' => 'cash-payment',
            'entry_date' => '2026-12-18',
            'party_id' => $brokerAccount->id,
            'description' => 'Broker commission payment',
            'amount' => 250,
        ]);

        $this->put(route('parties.update', $mainParty), [
            'type' => 'Buyer',
            'name' => 'Changed Name',
        ])->assertSessionHasErrors([
            'set_as_broker' => 'The broker commission account cannot be removed because it has ledger activity.',
        ]);

        $this->assertDatabaseHas('parties', ['id' => $mainParty->id, 'name' => 'Active Broker']);
        $this->assertDatabaseHas('parties', ['id' => $brokerAccount->id, 'main_party_id' => $mainParty->id]);
    }
}
