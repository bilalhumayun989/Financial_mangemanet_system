<?php

namespace Tests\Feature\Commands;

use App\Models\BusinessEntry;
use App\Models\Party;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostExistingTransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfill_synchronizes_an_eligible_cash_receipt_once(): void
    {
        $buyer = Party::create(['type' => 'Buyer', 'name' => 'Backfill Buyer']);
        BusinessEntry::create([
            'page' => 'cash-receipt',
            'entry_date' => '2026-12-01',
            'party_id' => $buyer->id,
            'description' => 'Historical receipt',
            'payment_method' => 'Cash',
            'amount' => 80,
            'posted' => true,
        ]);

        $this->artisan('accounting:post-existing')->assertExitCode(Command::SUCCESS);
        $this->artisan('accounting:post-existing')->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('journal_lines', 2);
    }

    public function test_backfill_skips_ambiguous_historical_journal_vouchers(): void
    {
        $entry = BusinessEntry::create([
            'page' => 'journal-voucher',
            'entry_date' => '2026-12-01',
            'description' => 'Historical journal without account mapping',
            'amount' => 80,
            'posted' => true,
        ]);

        $this->artisan('accounting:post-existing')
            ->expectsOutputToContain('debit and credit accounts must be assigned manually')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseMissing('journal_entries', ['source_business_entry_id' => $entry->id]);
    }
}
