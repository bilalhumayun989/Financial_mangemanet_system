<?php

namespace Tests\Feature;

use App\Accounting\YearEndProfitDistributionService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BusinessHomeExpensesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_expenses_page_has_named_expense_fields_and_keeps_legacy_entries_visible(): void
    {
        BusinessEntry::query()->create([
            'page' => 'drawings',
            'entry_date' => '2026-12-01',
            'description' => 'Legacy household bill',
            'amount' => 45,
            'notes' => 'Legacy note',
        ]);

        $this->get(route('business.page', 'home-expenses'))
            ->assertOk()
            ->assertSee('Home Expenses')
            ->assertSee('Expense Name')
            ->assertSee('Amount')
            ->assertSee('Note')
            ->assertSee('Legacy household bill')
            ->assertSee('Legacy note')
            ->assertSee('href="'.route('business.page', 'home-expenses').'"', false)
            ->assertSee('data-page-key="home-expenses"', false);

        $this->get(route('business.page', 'drawings'))
            ->assertRedirect(route('business.page', 'home-expenses'));
    }

    public function test_home_expense_saves_with_a_positive_amount_and_posts_to_home_expenses(): void
    {
        $this->post(route('business.store', 'home-expenses'), [
            'entry_date' => '2026-12-02',
            'description' => 'Household electricity',
            'amount' => '80.25',
            'notes' => 'December bill',
        ])->assertRedirect(route('business.page', 'home-expenses'));

        $entry = BusinessEntry::query()->where('page', 'home-expenses')->sole();
        $this->assertSame('Household electricity', $entry->description);
        $this->assertSame('80.25', $entry->amount);
        $this->assertSame('December bill', $entry->notes);

        $this->post(route('reports.day-book.toggle-posted', $entry))->assertRedirect();

        $entry->refresh();
        $journal = JournalEntry::query()->where('source_business_entry_id', $entry->id)->firstOrFail();
        $homeExpenses = ChartAccount::query()->where('posting_role', 'home_expenses')->sole();
        $cash = ChartAccount::query()->where('posting_role', 'cash_in_hand')->sole();

        $this->assertTrue($entry->posted);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journal->id,
            'chart_account_id' => $homeExpenses->id,
            'debit' => 80.25,
            'credit' => 0,
        ]);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journal->id,
            'chart_account_id' => $cash->id,
            'debit' => 0,
            'credit' => 80.25,
        ]);

        $preview = app(YearEndProfitDistributionService::class)->preview(
            Carbon::parse('2026-12-01'),
            Carbon::parse('2026-12-31'),
        );

        $this->assertSame(80.25, $preview['summary']['home_expenses']);
    }

    public function test_home_expense_requires_a_positive_amount(): void
    {
        $this->from(route('business.page', 'home-expenses'))
            ->post(route('business.store', 'home-expenses'), [
                'entry_date' => '2026-12-02',
                'description' => 'Household electricity',
                'amount' => '0',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseMissing('business_entries', [
            'page' => 'home-expenses',
            'description' => 'Household electricity',
        ]);
    }
}
