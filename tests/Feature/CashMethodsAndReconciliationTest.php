<?php

namespace Tests\Feature;

use App\Models\BusinessEntry;
use App\Models\CashReconciliation;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Party;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CashMethodsAndReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-20 10:00:00');
    }

    public function test_cash_cheque_and_each_bank_post_to_their_own_ledger(): void
    {
        $hbl = $this->addBank('HBL');
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Paying Buyer']);

        $this->saveVoucher('cash-receipt', $buyer->id, [
            ['payment_method' => 'Cash', 'cheque_number' => 'IGNORED', 'amount' => 100],
            ['payment_method' => 'Cheque', 'cheque_number' => '004512', 'bank_account_id' => $hbl, 'amount' => 200],
            ['payment_method' => 'Bank', 'bank_account_id' => $hbl, 'amount' => 300],
        ])->assertSessionHasNoErrors();
        $this->postAll();

        $this->assertSame([100.0, 200.0, 300.0], [$this->balance($this->role('cash_in_hand')), $this->balance($this->role('cheque_on_hand')), $this->balance($hbl)]);
        $rows = BusinessEntry::query()->with('bankAccount')->orderBy('id')->get();
        $this->assertSame([null, null, $hbl], $rows->pluck('bank_account_id')->all());
        $this->assertSame(['Cash', 'Cheque 004512', 'Bank · HBL'], $rows->map->paymentMethodText()->all());
        $this->assertSame('Cash receipt via Bank · HBL', $rows[2]->description);

        $this->get(route('business.page', 'cash-receipt'))->assertOk()->assertSee('Cash, Cheque 004512, Bank · HBL');
        $this->get(route('accounts.report', ['report' => 'cash-receipt-report', 'preview' => 1]))->assertOk()
            ->assertViewHas('methodTotals', fn ($totals): bool => $totals->all() === ['Cash' => 100.0, 'Cheque' => 200.0, 'Bank · HBL' => 300.0])
            ->assertSee('account_id='.$hbl.'&amp;', false);
    }

    public function test_a_cheque_needs_its_number_and_a_bank_must_be_a_bank_account(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Paying Buyer']);

        $this->saveVoucher('cash-receipt', $buyer->id, [['payment_method' => 'Cheque', 'amount' => 200]])
            ->assertSessionHasErrors(['lines.0.cheque_number' => 'Enter the cheque number.']);
        foreach (['cash_in_hand', 'cheque_on_hand', 'owner_capital'] as $role) {
            $this->saveVoucher('cash-receipt', $buyer->id, [['payment_method' => 'Bank', 'bank_account_id' => $this->role($role), 'amount' => 200]])
                ->assertSessionHasErrors('lines.0.bank_account_id');
        }
        $this->assertDatabaseCount('business_entries', 0);
    }

    public function test_a_cheque_in_hand_is_deposited_by_paying_the_bank(): void
    {
        $hbl = $this->addBank('HBL');
        $this->saveVoucher('cash-payment', 'account-'.$hbl, [['payment_method' => 'Cheque', 'cheque_number' => '77', 'amount' => 200]])->assertSessionHasNoErrors();
        $this->postAll();
        $this->assertSame([200.0, -200.0], [$this->balance($hbl), $this->balance($this->role('cheque_on_hand'))]);

        $this->saveVoucher('cash-payment', 'account-'.$hbl, [['payment_method' => 'Bank', 'bank_account_id' => $hbl, 'amount' => 5]])->assertSessionHasErrors('party_id');
        $this->saveVoucher('cash-payment', 'account-'.$this->role('cheque_on_hand'), [['payment_method' => 'Cheque', 'cheque_number' => '78', 'amount' => 5]])->assertSessionHasErrors('party_id');
    }

    public function test_a_new_bank_gets_the_next_code_beside_cash_at_bank_and_no_double_name(): void
    {
        $general = ChartAccount::query()->where('posting_role', 'cash_at_bank')->sole();
        $bank = ChartAccount::query()->findOrFail($this->addBank('  Meezan   Bank '));

        $this->assertSame(['Meezan Bank', $general->parent_id, 'assets', 'debit'], [$bank->name, $bank->parent_id, $bank->category, $bank->normal_balance]);
        $this->postJson(route('banks.store'), ['name' => 'meezan bank'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson(route('banks.store'), ['name' => ' '])->assertUnprocessable();
        $this->get(route('business.page', 'cash-payment'))->assertOk()
            ->assertViewHas('bankAccounts', fn ($banks): bool => $banks->pluck('name')->all() === [$general->name, 'Meezan Bank'])
            ->assertSee('id="bank-dialog"', false);
        $this->get(route('accounts.report', 'asset-management'))->assertOk()->assertSee('Meezan Bank')->assertSee('Cash in Hand')->assertDontSee('Owner Capital');
    }

    public function test_opening_balance_makes_the_books_start_from_the_typed_amounts(): void
    {
        $this->receiveCash('2026-12-05', 40);
        $this->receiveCash('2026-12-10', 25);
        $this->get(route('cash-reconciliation.index'))->assertOk()->assertSee('Save Opening Balance')->assertDontSee('Save Reconciliation');
        $this->saveCount(1, 1)->assertSessionHasErrors('reconciled_on');

        $this->post(route('cash-reconciliation.opening.store'), ['reconciled_on' => '2026-12-10', 'counted_cash' => 1000, 'counted_cheque' => 300])->assertSessionHasNoErrors();
        $this->assertBooks(1025.0, 300.0);
        $this->post(route('cash-reconciliation.opening.store'), ['reconciled_on' => '2026-12-10', 'counted_cash' => 5, 'counted_cheque' => 5])->assertSessionHasErrors('reconciled_on');

        $this->put(route('cash-reconciliation.opening.update'), ['reconciled_on' => '2026-12-10', 'counted_cash' => 500, 'counted_cheque' => 0])->assertSessionHasNoErrors();
        $this->assertBooks(525.0, 0.0);
        $this->assertSame(1, JournalEntry::query()->where('reference', 'OPENING-CASH')->count());
        $this->assertSame(0.0, round(JournalLine::query()->get()->sum(fn (JournalLine $line): float => $line->debit - $line->credit), 2));
        $this->assertSame(2, CashReconciliation::query()->where('is_opening', true)->count());

        // The same amount as the books already had needs no journal.
        $this->put(route('cash-reconciliation.opening.update'), ['reconciled_on' => '2026-12-10', 'counted_cash' => 40, 'counted_cheque' => 0])->assertSessionHasNoErrors();
        $this->assertSame(0, JournalEntry::query()->where('reference', 'OPENING-CASH')->count());
        $this->assertBooks(65.0, 0.0);
    }

    public function test_every_count_is_kept_in_the_log_and_never_changes_the_books(): void
    {
        $this->post(route('cash-reconciliation.opening.store'), ['reconciled_on' => '2026-12-10', 'counted_cash' => 1000, 'counted_cheque' => 300]);
        $journals = JournalEntry::query()->count();

        $this->saveCount(1000, 300)->assertSessionHas('success', 'Reconciled: everything is the same.');
        $this->receiveCash('2026-12-19', 50);
        $this->saveCount(1000, 310.5, ['notes' => 'Rs 50 with the driver'])->assertSessionHas('warning', 'Saved with a difference. See the log below.');

        [$first, $second] = CashReconciliation::query()->where('is_opening', false)->orderBy('id')->get()->all();
        $this->assertSame([0.0, 0.0], array_column($first->results(), 'difference'));
        $this->assertSame([-50.0, 10.5], array_column($second->results(), 'difference'));
        $this->assertSame('1050.00', $second->system_cash);
        $this->assertSame($journals + 1, JournalEntry::query()->count());
        $this->get(route('cash-reconciliation.index'))->assertOk()
            ->assertSee('Short Rs 50.00')->assertSee('Extra Rs 10.50')->assertSee('Rs 50 with the driver')->assertSee('Reconciliation Log (3)');

        $this->saveCount(1, 1, ['reconciled_on' => '2026-12-09'])->assertSessionHasErrors('reconciled_on');
        $this->saveCount(1, 1, ['reconciled_on' => '2026-12-21'])->assertSessionHasErrors('reconciled_on');
        $this->saveCount(-1, 1)->assertSessionHasErrors('counted_cash');
    }

    public function test_banks_open_and_reconcile_by_name(): void
    {
        [$hbl, $meezan] = [$this->addBank('HBL'), $this->addBank('Meezan')];
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Bank Buyer']);
        $opening = ['reconciled_on' => '2026-12-10', 'counted_cash' => 10, 'counted_cheque' => 0];
        $this->post(route('cash-reconciliation.opening.store'), [...$opening, 'banks' => [$hbl => 5000, $meezan => '']])->assertSessionHasNoErrors();
        $this->saveVoucher('cash-receipt', $buyer->id, [['payment_method' => 'Bank', 'bank_account_id' => $hbl, 'amount' => 300]], '2026-12-12');
        $this->postAll();
        $this->assertSame([5300.0, 0.0], [$this->balance($hbl), $this->balance($meezan)]);

        $this->saveCount(10, 0, ['banks' => [$hbl => 5300, $meezan => '']])->assertSessionHas('success');
        $this->saveCount(10, 0, ['banks' => [$hbl => 5200, $meezan => -40]])->assertSessionHas('warning');
        $results = CashReconciliation::query()->latest('id')->firstOrFail()->results();
        $this->assertSame(['Cash in hand' => 0.0, 'Cheques in hand' => 0.0, 'HBL' => -100.0, 'Meezan' => -40.0], array_column($results, 'difference', 'name'));
        $this->get(route('cash-reconciliation.index'))->assertOk()->assertSee('HBL in the books')->assertSee('Short Rs 100.00');
        $this->saveCount(10, 0, ['banks' => [$this->role('owner_capital') => 5]])->assertSessionHasErrors('banks');

        // An empty box removes that bank's opening; a bank that is switched off keeps its own.
        ChartAccount::query()->whereKey($hbl)->update(['is_active' => false]);
        $this->put(route('cash-reconciliation.opening.update'), [...$opening, 'banks' => [$meezan => 70]])->assertSessionHasNoErrors();
        $this->assertSame([5300.0, 70.0], [$this->balance($hbl), $this->balance($meezan)]);
        $this->put(route('cash-reconciliation.opening.update'), [...$opening, 'banks' => [$meezan => '']])->assertSessionHasNoErrors();
        $this->assertSame([5300.0, 0.0], [$this->balance($hbl), $this->balance($meezan)]);
    }

    public function test_a_bank_code_is_automatic_or_typed(): void
    {
        $this->postJson(route('banks.store'), ['name' => 'HBL'])->assertCreated()->assertJsonPath('bank.code', '9004')->assertJsonPath('next_code', '9005');
        $this->postJson(route('banks.store'), ['name' => 'UBL', 'account_code' => '9050'])->assertCreated()->assertJsonPath('bank.code', '9050');
        foreach (['9050', '4001', '12', 'abcd'] as $code) {
            $this->postJson(route('banks.store'), ['name' => 'MCB', 'account_code' => $code])->assertUnprocessable()->assertJsonValidationErrors('account_code');
        }
        $this->get(route('business.page', 'cash-payment'))->assertViewHas('nextBankCode', '9005');
    }

    public function test_balances_belong_to_the_chosen_date_and_leave_out_unposted_entries(): void
    {
        $this->post(route('cash-reconciliation.opening.store'), ['reconciled_on' => '2026-12-10', 'counted_cash' => 1000, 'counted_cheque' => 0]);
        $this->receiveCash('2026-12-12', 50);
        $this->receiveCash('2026-12-15', 70, post: false);

        $this->get(route('cash-reconciliation.index', ['date' => '2026-12-11']))->assertViewHas('books', ['cash' => 1000.0, 'cheque' => 0.0])->assertViewHas('unpostedCount', 0);
        $this->get(route('cash-reconciliation.index'))->assertViewHas('books', ['cash' => 1050.0, 'cheque' => 0.0])
            ->assertSee('1 cash entry is not posted yet')->assertSee('posted=no', false);
        foreach (['2026-02-31', '1990-01-01', 'abc'] as $date) {
            $this->get(route('cash-reconciliation.index', ['date' => $date]))->assertOk();
        }
    }

    public function test_reconciliations_are_stored_encrypted(): void
    {
        $this->post(route('cash-reconciliation.opening.store'), ['reconciled_on' => '2026-12-10', 'counted_cash' => 987654, 'counted_cheque' => 0, 'notes' => 'Secret drawer']);

        $stored = (array) DB::connection()->getPdo()->query('select * from cash_reconciliations')->fetch(\PDO::FETCH_ASSOC);
        $this->assertStringNotContainsString('987654', $stored['counted_cash']);
        $this->assertStringNotContainsString('Secret', $stored['notes']);
    }

    public function test_a_role_needs_add_to_count_and_edit_to_change_the_opening(): void
    {
        $this->post(route('cash-reconciliation.opening.store'), ['reconciled_on' => '2026-12-10', 'counted_cash' => 10, 'counted_cheque' => 0]);
        $change = ['reconciled_on' => '2026-12-10', 'counted_cash' => 20, 'counted_cheque' => 0];
        $signIn = fn (array $actions) => $this->actingAs(User::factory()->create([
            'is_owner' => false, 'role_id' => Role::query()->create(['name' => implode('-', $actions), 'permissions' => ['cash-reconciliation' => $actions]])->id,
        ]));

        $signIn(['see']);
        $this->get(route('cash-reconciliation.index'))->assertOk()->assertDontSee('Change opening balance');
        $this->saveCount(10, 0)->assertForbidden();
        $this->postJson(route('banks.store'), ['name' => 'HBL'])->assertForbidden();

        $signIn(['see', 'add']);
        $this->saveCount(10, 0)->assertSessionHasNoErrors();
        $this->put(route('cash-reconciliation.opening.update'), $change)->assertForbidden();

        $signIn(['see', 'edit']);
        $this->put(route('cash-reconciliation.opening.update'), $change)->assertSessionHasNoErrors();
    }

    private function saveCount(float $cash, float $cheque, array $changes = [])
    {
        return $this->post(route('cash-reconciliation.store'), ['reconciled_on' => '2026-12-20', 'counted_cash' => $cash, 'counted_cheque' => $cheque, ...$changes]);
    }

    private function assertBooks(float $cash, float $cheque): void
    {
        $this->get(route('cash-reconciliation.index'))->assertOk()->assertViewHas('books', ['cash' => $cash, 'cheque' => $cheque]);
    }

    private function addBank(string $name): int
    {
        return $this->postJson(route('banks.store'), ['name' => $name])->assertCreated()->json('bank.id');
    }

    private function receiveCash(string $date, float $amount, bool $post = true): void
    {
        $buyer = Party::query()->firstOrCreate(['type' => 'Buyer', 'name' => 'Cash Buyer']);
        $this->saveVoucher('cash-receipt', $buyer->id, [['payment_method' => 'Cash', 'amount' => $amount]], $date)->assertSessionHasNoErrors();
        if ($post) {
            $this->postAll();
        }
    }

    private function saveVoucher(string $page, int|string $partyId, array $lines, string $date = '2026-12-05')
    {
        return $this->post(route('business.store', $page), ['entry_date' => $date, 'party_id' => $partyId, 'lines' => $lines]);
    }

    private function postAll(): void
    {
        BusinessEntry::query()->where('posted', false)->get()
            ->each(fn (BusinessEntry $entry) => $this->post(route('reports.day-book.toggle-posted', $entry))->assertSessionHasNoErrors());
    }

    private function role(string $role): int
    {
        return ChartAccount::query()->where('posting_role', $role)->sole()->id;
    }

    private function balance(int $accountId): float
    {
        return round(JournalLine::query()->where('chart_account_id', $accountId)->get()->sum(fn (JournalLine $line): float => $line->debit - $line->credit), 2);
    }
}
