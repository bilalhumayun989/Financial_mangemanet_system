<?php

namespace Tests\Feature\Http\Controllers;

use App\Accounting\ChartAccountService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartyControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_party_creation_assigns_the_next_code_in_its_configured_range(): void
    {
        $firstResponse = $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'Quick Buyer One',
        ]);
        $secondResponse = $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'Quick Buyer Two',
        ]);

        $firstResponse->assertCreated()
            ->assertJsonPath('party.name', 'Quick Buyer One')
            ->assertJsonPath('party.account_code', '23001');
        $secondResponse->assertCreated()
            ->assertJsonPath('party.name', 'Quick Buyer Two')
            ->assertJsonPath('party.account_code', '23002');

        $controlAccount = ChartAccount::query()->where('party_type', 'Buyer')->firstOrFail();
        $secondParty = Party::query()->where('name', 'Quick Buyer Two')->firstOrFail();
        $this->assertDatabaseHas('chart_accounts', [
            'party_id' => $secondParty->id,
            'code' => '23002',
            'parent_id' => $controlAccount->id,
        ]);
    }

    public function test_quick_party_creation_uses_the_party_type_range_and_ignores_a_user_supplied_code(): void
    {
        $response = $this->postJson(route('parties.quick-store'), [
            'type' => 'Supplier',
            'name' => 'Auto Coded Supplier',
            'preferred_account_code' => '1000',
        ]);

        $response->assertCreated();
        $assignedCode = (int) $response->json('party.account_code');
        $this->assertGreaterThanOrEqual(6001, $assignedCode);
        $this->assertLessThanOrEqual(6999, $assignedCode);
        $this->assertDatabaseHas('parties', [
            'name' => 'Auto Coded Supplier',
            'account_code' => (string) $assignedCode,
        ]);
    }

    public function test_quick_party_creation_derives_type_from_the_selected_code(): void
    {
        $response = $this->postJson(route('parties.quick-store'), [
            'name' => 'Code Selected Supplier',
            'account_code' => '6001',
            'type' => 'Buyer',
        ]);

        $response->assertCreated()
            ->assertJsonPath('party.type', 'Supplier')
            ->assertJsonPath('party.account_code', '6001');
        $this->assertDatabaseHas('parties', [
            'name' => 'Code Selected Supplier',
            'type' => 'Supplier',
            'account_code' => '6001',
        ]);
    }

    public function test_quick_party_creation_blocks_save_when_the_configured_range_is_full(): void
    {
        ChartAccount::query()->where('party_type', 'Buyer')->update([
            'party_code_start' => '1301',
            'party_code_end' => '1301',
        ]);

        $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'First Buyer In Range',
        ])->assertCreated()->assertJsonPath('party.account_code', '1301');

        $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'Buyer Beyond Range',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.type.0', 'Range full for Buyer');
        $this->assertDatabaseMissing('parties', ['name' => 'Buyer Beyond Range']);
    }

    public function test_contact_code_selection_determines_party_type_and_only_offers_unused_codes(): void
    {
        $this->get(route('parties.index'))
            ->assertOk()
            ->assertSee('<select class="pt-input" id="account_code" name="account_code" required>', false)
            ->assertSee('<option value="23001" data-party-type="Buyer"', false)
            ->assertSee('<option value="6001" data-party-type="Supplier"', false)
            ->assertSee('name="type" id="party-type"', false)
            ->assertSee('partyType.value=type', false)
            ->assertDontSee('Party Type', false)
            ->assertDontSee('<optgroup', false);

        $this->post(route('parties.store'), [
            'name' => 'Code Selected Supplier',
            'account_code' => '6001',
            'type' => 'Buyer',
        ])->assertRedirect(route('parties.index', ['type' => 'Supplier']));

        $party = Party::query()->where('name', 'Code Selected Supplier')->firstOrFail();
        $this->assertSame('Supplier', $party->type);
        $this->assertSame('6001', $party->account_code);

        $this->get(route('parties.index'))
            ->assertOk()
            ->assertDontSee('<option value="6001" data-party-type="Supplier"', false)
            ->assertSee('<option value="6002" data-party-type="Supplier"', false);
    }

    public function test_contact_creation_rejects_an_account_code_that_is_already_used(): void
    {
        $existingParty = Party::create(['type' => 'Buyer', 'name' => 'Existing Buyer']);
        app(ChartAccountService::class)->ensurePartyAccount($existingParty);

        $this->from(route('parties.index'))->post(route('parties.store'), [
            'name' => 'Duplicate Code Buyer',
            'account_code' => '23001',
        ])->assertRedirect(route('parties.index'))
            ->assertSessionHasErrors('account_code');

        $this->assertDatabaseMissing('parties', ['name' => 'Duplicate Code Buyer']);
    }

    public function test_party_has_one_ledger_by_default_and_a_linked_broker_account_when_selected(): void
    {
        $this->post(route('parties.store'), [
            'type' => 'Buyer',
            'name' => 'Regular Buyer',
            'account_code' => '23001',
        ])->assertRedirect(route('parties.index', ['type' => 'Buyer']));

        $regularParty = Party::query()->where('name', 'Regular Buyer')->firstOrFail();
        $this->assertDatabaseCount('parties', 1);
        $this->assertDatabaseMissing('parties', ['main_party_id' => $regularParty->id]);

        $this->post(route('parties.store'), [
            'type' => 'Supplier',
            'name' => 'Selected Broker',
            'account_code' => '6001',
            'set_as_broker' => '1',
        ])->assertRedirect(route('parties.index', ['type' => 'Supplier']));

        $mainParty = Party::query()->where('name', 'Selected Broker')->firstOrFail();
        $brokerAccount = $mainParty->brokerAccount;

        $this->assertNotNull($brokerAccount);
        $this->assertSame('Broker', $brokerAccount->type);
        $this->assertSame('B.Selected Broker', $brokerAccount->name);
        $this->assertSame($mainParty->id, $brokerAccount->main_party_id);
        $this->assertSame('6001', $mainParty->account_code);
        $this->assertSame('26001', $brokerAccount->account_code);
        $this->assertSame('26000', ChartAccount::query()->where('party_id', $brokerAccount->id)->sole()->parent->code);
        $this->assertDatabaseCount('parties', 3);
    }

    public function test_party_type_cannot_change_after_its_ledger_code_is_assigned(): void
    {
        $party = Party::create(['type' => 'Buyer', 'name' => 'Fixed Type Buyer']);
        $account = app(ChartAccountService::class)->ensurePartyAccount($party);

        $this->put(route('parties.update', $party), [
            'type' => 'Supplier',
            'name' => 'Fixed Type Buyer',
        ])->assertSessionHasErrors([
            'type' => 'A party type cannot be changed after its ledger account has been created.',
        ]);

        $this->assertDatabaseHas('parties', ['id' => $party->id, 'type' => 'Buyer']);
        $this->assertDatabaseHas('chart_accounts', ['id' => $account->id, 'code' => '23001']);
    }

    public function test_party_with_transaction_history_is_deactivated_instead_of_deleted(): void
    {
        $party = Party::create(['type' => 'Supplier', 'name' => 'Historical Supplier']);
        $account = app(ChartAccountService::class)->ensurePartyAccount($party);
        BusinessEntry::create([
            'page' => 'cash-payment',
            'entry_date' => '2026-12-18',
            'party_id' => $party->id,
            'description' => 'Historical supplier payment',
            'amount' => 80,
        ]);

        $this->delete(route('parties.destroy', $party))
            ->assertRedirect(route('parties.index'))
            ->assertSessionHas('success', 'Historical Supplier has transaction history and was deactivated to preserve its ledger.');

        $this->assertModelExists($party->fresh());
        $this->assertDatabaseHas('chart_accounts', ['id' => $account->id, 'is_active' => false]);
    }

    public function test_deleting_a_party_without_activity_retires_its_code_instead_of_reusing_it(): void
    {
        $party = Party::create(['type' => 'Buyer', 'name' => 'Unused Buyer']);
        $account = app(ChartAccountService::class)->ensurePartyAccount($party);

        $this->delete(route('parties.destroy', $party))
            ->assertRedirect(route('parties.index'))
            ->assertSessionHas('success', 'Unused Buyer deleted. Its account code is retired and will not be reused.');

        $this->postJson(route('parties.quick-store'), [
            'type' => 'Buyer',
            'name' => 'Replacement Buyer',
        ])->assertCreated()->assertJsonPath('party.account_code', '23002');

        $this->assertDatabaseHas('chart_accounts', [
            'id' => $account->id,
            'code' => '23001',
            'party_id' => null,
            'is_active' => false,
        ]);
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
            'account_code' => '23001',
        ]);
        $this->post(route('parties.store'), [
            'type' => 'Buyer',
            'name' => 'Selected Broker',
            'account_code' => '23002',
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
            'account_code' => '5001',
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
        $this->assertDatabaseHas('chart_accounts', [
            'code' => '26001',
            'party_id' => null,
            'is_active' => false,
        ]);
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

    public function test_typing_b_dot_name_opens_that_partys_brokerage_account_under_brokery_khata(): void
    {
        $this->post(route('parties.store'), ['name' => 'Ali', 'account_code' => '23001'])->assertRedirect();
        $ali = Party::query()->where('name', 'Ali')->sole();

        $this->post(route('parties.store'), ['name' => 'b.ali'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('parties.index', ['type' => 'Broker']));

        $brokerage = $ali->brokerAccount()->sole();
        $this->assertSame('B.Ali', $brokerage->name);
        $this->assertSame('Broker', $brokerage->type);
        $this->assertSame('26001', $brokerage->account_code);
        $this->assertSame('23001', $ali->fresh()->account_code);
        $brokerageLedger = ChartAccount::query()->where('party_id', $brokerage->id)->sole();
        $this->assertSame('26000', $brokerageLedger->parent->code);
        $this->assertSame('B.Ali', $brokerageLedger->name);

        $this->post(route('parties.store'), ['name' => 'B. Ali'])->assertSessionHasNoErrors();
        $this->assertSame(1, Party::query()->where('main_party_id', $ali->id)->count());
    }

    public function test_broker_boxes_open_a_brokerage_account_from_b_dot_name(): void
    {
        $this->post(route('parties.store'), ['name' => 'Bilal Traders', 'account_code' => '6001'])->assertRedirect();

        $this->postJson(route('parties.brokerage-account'), ['name' => 'b.bilal traders'])
            ->assertCreated()
            ->assertJsonPath('party.name', 'B.Bilal Traders')
            ->assertJsonPath('party.type', 'Broker')
            ->assertJsonPath('party.account_code', '26001');

        $this->postJson(route('parties.brokerage-account'), ['name' => 'b.nobody'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_b_dot_name_is_rejected_when_the_main_party_name_is_ambiguous(): void
    {
        $this->post(route('parties.store'), ['name' => 'Usman', 'account_code' => '23001'])->assertRedirect();
        $this->post(route('parties.store'), ['name' => 'Usman', 'account_code' => '6001'])->assertRedirect();

        $this->post(route('parties.store'), ['name' => 'b.usman'])->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('parties', ['name' => 'B.Usman']);
    }

    public function test_opening_balance_is_posted_as_a_journal_and_kept_in_sync(): void
    {
        $this->post(route('parties.store'), ['name' => 'Opening Buyer', 'account_code' => '23001', 'opening_balance' => '500'])->assertRedirect();
        $party = Party::query()->where('name', 'Opening Buyer')->sole();
        $partyAccount = ChartAccount::query()->where('party_id', $party->id)->sole();
        $capital = ChartAccount::query()->where('posting_role', 'owner_capital')->sole();

        $journal = JournalEntry::query()->where('source_party_id', $party->id)->sole();
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $journal->id, 'chart_account_id' => $partyAccount->id, 'debit' => 500, 'credit' => 0]);
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $journal->id, 'chart_account_id' => $capital->id, 'debit' => 0, 'credit' => 500]);

        $this->put(route('parties.update', $party), ['type' => 'Buyer', 'name' => 'Opening Buyer', 'opening_balance' => '-200'])->assertRedirect();
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $journal->id, 'chart_account_id' => $partyAccount->id, 'debit' => 0, 'credit' => 200]);
        $this->assertDatabaseCount('journal_lines', 2);

        $this->put(route('parties.update', $party), ['type' => 'Buyer', 'name' => 'Opening Buyer', 'opening_balance' => '0'])->assertRedirect();
        $this->assertDatabaseMissing('journal_entries', ['source_party_id' => $party->id]);
        $this->assertDatabaseCount('journal_lines', 0);
    }
}
