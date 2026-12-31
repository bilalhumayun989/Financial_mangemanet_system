<?php

namespace Tests\Feature;

use App\Accounting\ChartAccountService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Party;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DayBookSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_lists_and_posts_what_waits_in_the_day_book(): void
    {
        $this->get(route('dashboard'))->assertOk()->assertSee('Nothing is waiting in the Day Book.');

        $old = $this->expense('business-expenses', 'Old office rent', 900, '2025-01-05');
        $tea = $this->expense('business-expenses', 'Office tea', 120, '2026-12-05');
        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('dayBookEntries', fn (Collection $entries): bool => $entries->pluck('id')->all() === [$old->id, $tea->id])
            ->assertSee('2 to post')->assertSee('Old office rent')
            ->assertSee(route('reports.day-book.toggle-posted', $tea), false);

        $this->from(route('dashboard'))->post(route('reports.day-book.toggle-posted', $tea))->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertViewHas('dayBookEntries', fn (Collection $entries): bool => $entries->pluck('id')->all() === [$old->id]);

        $this->actingAs(User::factory()->for(Role::factory()->create(['permissions' => ['dashboard' => ['see']]]))->create());
        $this->get(route('dashboard'))->assertOk()->assertDontSee('id="dashboard-day-book"', false);
    }

    public function test_business_expense_has_the_home_expense_fields_and_posts_to_operating_expenses(): void
    {
        $fields = fn (string $page): array => $this->fieldNames($this->get(route('business.page', $page))->assertOk()->assertSee('Expense Name')->getContent());
        $this->assertSame(['entry_date', 'description', 'amount', 'notes'], $fields('business-expenses'));
        $this->assertSame($fields('home-expenses'), $fields('business-expenses'));
        $this->get(route('dashboard'))->assertSee('href="'.route('business.page', 'business-expenses').'"', false);

        $this->post(route('business.store', 'business-expenses'), ['entry_date' => '2026-12-05', 'description' => 'Office tea'])->assertSessionHasErrors('amount');
        $tea = $this->expense('business-expenses', 'Office tea', 120, '2026-12-05', 'For guests');
        $this->assertSame(['Office tea', '120.00', 'For guests', false], [$tea->description, $tea->amount, $tea->notes, $tea->posted]);
        $this->assertSame(0, JournalEntry::count(), 'It waits in the Day Book first.');

        $this->selected('post', $tea)->assertSessionHasNoErrors();
        $this->assertSame(['operating_expenses' => 120.0, 'cash_in_hand' => -120.0], $this->balances());
        $this->get(route('accounts.report', ['report' => 'expense-ledger', 'from' => '2026-12-01', 'to' => '2026-12-31', 'preview' => 1]))
            ->assertSee('Office tea')->assertSee(route('business.page', ['page' => 'business-expenses', 'record' => $tea->id]), false);

        $this->put(route('business.update', ['page' => 'business-expenses', 'entry' => $tea]), ['entry_date' => '2026-12-05', 'description' => 'Office tea', 'amount' => 150])->assertSessionHasNoErrors();
        $this->assertSame(150.0, $this->balances()['operating_expenses']);
        $this->delete(route('business.destroy', ['page' => 'business-expenses', 'entry' => $tea]))->assertSessionHasNoErrors();
        $this->assertSame(0, JournalLine::count());
    }

    public function test_day_book_opens_with_every_waiting_entry_whatever_its_date_or_reference(): void
    {
        $this->travelTo('2026-12-20 10:00');
        $old = $this->expense('business-expenses', 'Old rent', 10, '2026-03-02');
        $home = $this->expense('home-expenses', 'Late bill', 20, '2027-01-04');
        $this->post(route('business.store', 'cash-detail'), ['entry_date' => '2026-12-20', 'entry_type' => 'Expense', 'description' => 'Long reference', 'reference' => 'BILL-1234567', 'amount' => 30])->assertSessionHasNoErrors();
        $long = BusinessEntry::latest('id')->first();

        $this->dayBook()->assertViewHas('waitingOutside', 0)
            ->assertViewHas('dayEntries', fn (Collection $rows): bool => $rows->pluck('id')->all() === [$old->id, $long->id, $home->id])
            ->assertSee('60.00')->assertSee('id="db-select-all"', false);
        $this->get(route('accounts.report', 'day-book'))->assertSee('value="2026-03-02"', false)->assertSee('value="2027-01-04"', false);

        // Narrower dates say what they leave out, and a chosen voucher range still filters.
        $this->dayBook(['from' => '2026-12-20', 'to' => '2026-12-20'])->assertViewHas('waitingOutside', 2)->assertSee('2 more entries are waiting');
        $this->dayBook(['voucher_to' => 50])->assertViewHas('dayEntries', fn (Collection $rows): bool => ! $rows->contains('id', $long->id));
        $this->dayBook(['posted' => 'yes'])->assertViewHas('dayEntries', fn (Collection $rows): bool => $rows->isEmpty())->assertDontSee('id="db-select-all"', false);
    }

    public function test_selected_entries_are_posted_unposted_and_deleted_together(): void
    {
        $entries = [$this->expense('business-expenses', 'Tea', 10), $this->expense('home-expenses', 'Milk', 20)];
        $untouched = $this->expense('business-expenses', 'Not ticked', 99);

        $this->selected('post', ...$entries)->assertSessionHasNoErrors()->assertSessionHas('success', '2 entries posted.');
        $this->assertSame(-30.0, $this->balances()['cash_in_hand']);
        $this->assertFalse($untouched->fresh()->posted);

        // Posting again must never flip an entry back.
        $this->selected('post', ...$entries)->assertSessionHasNoErrors();
        $this->assertSame(2, JournalEntry::count());

        $this->selected('unpost', ...$entries)->assertSessionHas('success', '2 entries unposted.');
        $this->assertSame(0, JournalEntry::count());

        $this->selected('delete', ...$entries)->assertSessionHas('success', '2 entries deleted.');
        $this->assertSame([$untouched->id], BusinessEntry::pluck('id')->all());
    }

    public function test_one_entry_that_cannot_be_posted_does_not_stop_the_others(): void
    {
        $good = $this->expense('business-expenses', 'Tea', 10);
        $bad = BusinessEntry::create(['page' => 'cash-detail', 'entry_date' => '2026-12-05', 'reference' => 'NO-TYPE', 'description' => 'No type', 'amount' => 5]);

        $this->selected('post', $bad, $good)->assertSessionHas('success', '1 entry posted.')->assertSessionHasErrors();
        $this->assertStringContainsString('NO-TYPE:', session('errors')->first());
        $this->assertSame([true, false], [$good->fresh()->posted, $bad->fresh()->posted]);
    }

    public function test_selected_delivery_orders_keep_their_confirm_step_and_their_lock(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Bulk Buyer']);
        app(ChartAccountService::class)->ensurePartyAccount($buyer);
        BusinessEntry::create(['page' => 'purchase-voucher', 'entry_date' => '2026-12-01', 'description' => 'Stock', 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 50, 'amount' => 500, 'posted' => true]);
        $this->post(route('business.store', 'sale-voucher'), ['entry_date' => '2026-12-05', 'party_id' => $buyer->id, 'yarn_type' => 'Direct 30s', 'quality_code' => '3030', 'quantity' => 5, 'unit_price' => 20])->assertSessionHasNoErrors();
        $sale = BusinessEntry::where('page', 'sale-voucher')->sole();

        $this->selected('post', $sale)->assertSessionHas('success', '1 entry posted. 1 D.O. now waits on the Dashboard for confirmation.');
        $this->assertNull($sale->fresh()->confirmed_at);
        $this->selected('complete', $sale)->assertSessionHasErrors();
        $this->assertFalse((bool) $sale->fresh()->lifted);

        $this->post(route('reports.day-book.confirm', $sale))->assertSessionHasNoErrors();
        foreach (['unpost', 'delete'] as $action) {
            $this->selected($action, $sale)->assertSessionHasErrors()->assertSessionMissing('success');
        }
        $this->assertNotNull($sale->fresh()?->confirmed_at);

        $this->selected('complete', $sale)->assertSessionHasNoErrors();
        $this->assertTrue((bool) $sale->fresh()->lifted);
    }

    public function test_deleting_every_line_of_a_cash_voucher_works_and_bad_requests_are_refused(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Bulk Supplier']);
        app(ChartAccountService::class)->ensurePartyAccount($supplier);
        $this->post(route('business.store', 'cash-payment'), ['entry_date' => '2026-12-05', 'party_id' => $supplier->id, 'lines' => [['payment_method' => 'Cash', 'amount' => 5], ['payment_method' => 'Bank', 'amount' => 6]]])->assertSessionHasNoErrors();
        $lines = BusinessEntry::all();

        $this->post(route('reports.day-book.selected'), ['action' => 'delete', 'entries' => ''])->assertSessionHasErrors('entries');
        $this->post(route('reports.day-book.selected'), ['action' => 'confirm', 'entries' => (string) $lines[0]->id])->assertSessionHasErrors('action');
        $this->selected('delete', ...$lines->all())->assertSessionHasNoErrors();
        $this->assertSame(0, BusinessEntry::count());
    }

    private function expense(string $page, string $name, float $amount, string $date = '2026-12-05', ?string $note = null): BusinessEntry
    {
        $this->post(route('business.store', $page), ['entry_date' => $date, 'description' => $name, 'amount' => $amount, 'notes' => $note])->assertSessionHasNoErrors();

        return BusinessEntry::where('page', $page)->latest('id')->firstOrFail();
    }

    private function selected(string $action, BusinessEntry ...$entries): TestResponse
    {
        return $this->from(route('accounts.report', 'day-book'))
            ->post(route('reports.day-book.selected'), ['action' => $action, 'entries' => collect($entries)->pluck('id')->implode(',')])
            ->assertRedirect(route('accounts.report', 'day-book'));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function dayBook(array $filters = []): TestResponse
    {
        return $this->get(route('accounts.report', ['report' => 'day-book', 'preview' => 1, ...$filters]))->assertOk();
    }

    /**
     * @return array<string, float> net debit by posting role
     */
    private function balances(): array
    {
        return ChartAccount::whereNotNull('posting_role')->whereHas('journalLines')->orderByDesc('code')->get()
            ->mapWithKeys(fn (ChartAccount $account): array => [$account->posting_role => (float) $account->journalLines()->sum('debit') - (float) $account->journalLines()->sum('credit')])
            ->sortDesc()->all();
    }

    /**
     * @return list<string>
     */
    private function fieldNames(string $html): array
    {
        preg_match('/<form id="entry-form".*?<\/form>/s', $html, $form);
        preg_match_all('/ name="([a-z_]+)"/', $form[0], $names);

        return array_values(array_diff($names[1], ['_token', '_method']));
    }
}
