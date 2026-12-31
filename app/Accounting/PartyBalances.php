<?php

namespace App\Accounting;

use App\Models\BusinessEntry;
use App\Models\JournalLine;
use App\Models\Party;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PartyBalances
{
    /**
     * Balance of every party's account from posted journals up to a date: above zero the party owes
     * us (receivable), below zero we owe the party (payable).
     *
     * @return Collection<int, float>
     */
    public function upTo(?CarbonInterface $to = null, ?int $partyId = null): Collection
    {
        return JournalLine::query()
            ->join('chart_accounts', 'chart_accounts.id', '=', 'journal_lines.chart_account_id')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereNotNull('chart_accounts.party_id')
            ->when($partyId, fn ($query) => $query->where('chart_accounts.party_id', $partyId))
            ->when($to, fn ($query) => $query->whereDate('journal_entries.entry_date', '<=', $to->toDateString()))
            ->orderBy('chart_accounts.party_id')
            ->toBase()
            ->get(['chart_accounts.party_id', 'journal_lines.debit', 'journal_lines.credit'])
            ->groupBy('party_id')
            ->map(fn (Collection $lines): float => round((float) $lines->sum('debit') - (float) $lines->sum('credit'), 2));
    }

    /**
     * What a buyer owes for its credit limit: the ledger balance, less money already received that
     * still waits in the Day Book.
     */
    public function creditUsed(Party $party): float
    {
        $waitingReceipts = (float) BusinessEntry::query()->where('party_id', $party->id)
            ->where('page', 'cash-receipt')->where('posted', false)->sum('amount');

        return round((float) $this->upTo(null, $party->id)->get($party->id, 0) - $waitingReceipts, 2);
    }

    /**
     * The credit used and the limit of every party that has a limit.
     *
     * @return Collection<int, array{limit: float, balance: float}>
     */
    public function creditPositions(): Collection
    {
        return Party::query()->where('credit_limit', '>', 0)->get()
            ->mapWithKeys(fn (Party $party): array => [$party->id => [
                'limit' => (float) $party->credit_limit,
                'balance' => $this->creditUsed($party),
            ]]);
    }
}
