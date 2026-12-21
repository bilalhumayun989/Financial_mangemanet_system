<?php

namespace App\Console\Commands;

use App\Accounting\JournalPostingService;
use App\Models\BusinessEntry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('accounting:post-existing')]
#[Description('Create balanced journal entries for eligible, previously posted transactions')]
class PostExistingTransactions extends Command
{
    public function handle(JournalPostingService $posting): int
    {
        $postedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;

        BusinessEntry::query()
            ->where(fn ($query) => $query->where('posted', true)->orWhereNotNull('confirmed_at'))
            ->orderBy('id')
            ->chunkById(100, function ($entries) use ($posting, &$postedCount, &$skippedCount, &$failedCount): void {
                foreach ($entries as $entry) {
                    if (in_array($entry->page, ['sale-voucher', 'delivery-order', 'bags-sale'], true) && ! $entry->confirmed_at) {
                        $this->warn("Skipped entry {$entry->id} ({$entry->page}): sale is not confirmed.");
                        $skippedCount++;

                        continue;
                    }

                    if ($entry->page === 'journal-voucher'
                        && (! $entry->debit_account_id || ! $entry->credit_account_id)) {
                        $this->warn("Skipped entry {$entry->id} (journal-voucher): debit and credit accounts must be assigned manually.");
                        $skippedCount++;

                        continue;
                    }

                    try {
                        $posting->sync($entry);
                        $postedCount++;
                    } catch (ValidationException $exception) {
                        $failedCount++;
                        $messages = collect($exception->errors())->flatten()->implode(' ');
                        $this->error("Entry {$entry->id} ({$entry->page}) was not posted: {$messages}");
                    }
                }
            });

        $this->line("Posted or synchronized: {$postedCount}; skipped for review: {$skippedCount}; failed validation: {$failedCount}.");

        return $skippedCount > 0 || $failedCount > 0 ? self::FAILURE : self::SUCCESS;
    }
}
