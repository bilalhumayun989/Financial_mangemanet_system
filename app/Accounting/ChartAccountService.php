<?php

namespace App\Accounting;

use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\Party;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChartAccountService
{
    /**
     * The control account type a party's ledger lives under. A brokerage account ("B.Ali") lives
     * under Brokery Khata, whether it is linked to a main party or was opened on its own.
     */
    public function ledgerTypeFor(Party $party): string
    {
        return $party->isBrokerageAccount() ? ChartAccount::BROKERAGE_LEDGER : $party->type;
    }

    /**
     * Opens the ledger of a brokerage account that has no main party ("B.Ali" without a party Ali).
     */
    public function openBrokerageLedger(Party $party): ChartAccount
    {
        return $this->ensurePartyAccount($party, ledgerType: ChartAccount::BROKERAGE_LEDGER);
    }

    public function ensurePartyAccount(Party $party, ?string $requestedCode = null, ?string $ledgerType = null): ChartAccount
    {
        if (! in_array($party->type, ChartAccount::SELECTABLE_PARTY_TYPES, true)) {
            throw ValidationException::withMessages(['type' => 'This contact type cannot receive an account code.']);
        }
        $ledgerType ??= $this->ledgerTypeFor($party);

        return DB::transaction(function () use ($party, $requestedCode, $ledgerType): ChartAccount {
            $parent = ChartAccount::query()->where('party_type', $ledgerType)->lockForUpdate()->first();
            if (! $parent) {
                throw ValidationException::withMessages([
                    'type' => $ledgerType === ChartAccount::BROKERAGE_LEDGER
                        ? 'Configure the Brokery Khata control account (party type Brokerage) before creating brokerage accounts.'
                        : 'Configure a party control account for '.$party->type.' contacts before creating a contact.',
                ]);
            }
            if (! $parent->is_active) {
                throw ValidationException::withMessages([
                    'type' => 'The '.$ledgerType.' control account is inactive.',
                ]);
            }

            $this->assertRangeConfigured($parent);
            $account = ChartAccount::query()->where('party_id', $party->id)->lockForUpdate()->first();

            if ($account && $account->parent_id !== $parent->id) {
                throw ValidationException::withMessages([
                    'type' => 'A contact cannot change party type after its ledger account has been created.',
                ]);
            }

            if ($account) {
                if ($requestedCode !== null && $requestedCode !== $account->code) {
                    throw ValidationException::withMessages([
                        'account_code' => 'An assigned party ledger code cannot be changed.',
                    ]);
                }
                if (! $this->blocks()->contains($parent, $account->code)) {
                    throw ValidationException::withMessages([
                        'account_code' => 'The party ledger code is outside its configured control account range.',
                    ]);
                }
                $account->update(['name' => $party->name]);
                $party->updateQuietly(['account_code' => $account->code]);

                return $account->fresh();
            }

            if ($requestedCode !== null
                && ($this->blocks()->upcomingPartyBlocks()[$parent->id] ?? null) === $this->blocks()->blockOf($requestedCode)) {
                $this->blocks()->openBlockFor($parent, $requestedCode);
            }
            $code = $requestedCode ?? $this->blocks()->takeNextCode($parent);
            if (! $this->blocks()->contains($parent, $code)) {
                throw ValidationException::withMessages([
                    'account_code' => 'Choose a code within the configured range for '.$party->type.'.',
                ]);
            }
            if (ChartAccount::query()->where('code', $code)->exists()) {
                throw ValidationException::withMessages([
                    'account_code' => 'That account code is no longer available. Choose another code.',
                ]);
            }

            $account = ChartAccount::query()->create([
                'code' => $code,
                'name' => $party->name,
                'category' => $parent->category,
                'normal_balance' => $parent->normal_balance,
                'parent_id' => $parent->id,
                'party_id' => $party->id,
                'is_active' => true,
                'is_system' => true,
                'sort_order' => (int) $code,
            ]);
            $party->updateQuietly(['account_code' => $account->code]);

            return $account;
        });
    }

    /**
     * @return array<string, list<string>>
     */
    public function availablePartyCodes(?array $partyTypes = null): array
    {
        $partyTypes ??= ChartAccount::SELECTABLE_PARTY_TYPES;
        $usedCodes = $this->blocks()->usedCodes();
        $upcomingBlocks = $this->blocks()->upcomingPartyBlocks();
        $controls = ChartAccount::query()
            ->whereIn('party_type', array_intersect($partyTypes, ChartAccount::SELECTABLE_PARTY_TYPES))
            ->where('is_active', true)
            ->get()
            ->keyBy('party_type');
        $availableCodes = [];

        foreach ($partyTypes as $partyType) {
            $control = $controls->get($partyType);
            if (! $control) {
                continue;
            }

            $codes = isset($upcomingBlocks[$control->id])
                ? array_map('strval', range($upcomingBlocks[$control->id] + 1, $upcomingBlocks[$control->id] + 999))
                : $this->blocks()->freeCodes($control, $usedCodes);
            if ($codes !== []) {
                $availableCodes[$partyType] = $codes;
            }
        }

        return $availableCodes;
    }

    public function partyTypeForCode(string $code): ?string
    {
        if (! preg_match('/^[1-9][0-9]{3,4}$/', $code)) {
            return null;
        }

        $controls = ChartAccount::query()
            ->whereIn('party_type', ChartAccount::SELECTABLE_PARTY_TYPES)
            ->where('is_active', true)
            ->get();
        $control = $controls->first(fn (ChartAccount $control): bool => $this->blocks()->contains($control, $code));
        if (! $control) {
            $controlId = array_search($this->blocks()->blockOf($code), $this->blocks()->upcomingPartyBlocks(), true);
            $control = $controlId === false ? null : $controls->firstWhere('id', $controlId);
        }

        return $control?->party_type;
    }

    /**
     * @return Builder<Party>
     */
    public function activePartyQuery(): Builder
    {
        $controls = ChartAccount::query()->whereNotNull('party_type')->where('is_active', true)->get();
        $activeAccountPartyIds = ChartAccount::query()
            ->select('chart_accounts.party_id')
            ->join('chart_accounts as party_controls', 'party_controls.id', '=', 'chart_accounts.parent_id')
            ->whereNotNull('chart_accounts.party_id')
            ->where('chart_accounts.is_active', true)
            ->where('party_controls.is_active', true)
            ->whereNotNull('party_controls.party_type')
            ->where(function ($query): void {
                $query->where(fn ($main) => $main->whereNull('parties.main_party_id')
                    ->whereColumn('party_controls.party_type', 'parties.type'))
                    ->orWhere(fn ($brokerage) => $brokerage->where('parties.type', 'Broker')
                        ->where('party_controls.party_type', ChartAccount::BROKERAGE_LEDGER));
            })
            ->where(function ($query) use ($controls): void {
                $query->whereRaw('1 = 0');
                foreach ($controls as $control) {
                    foreach ($this->blocks()->rangesOf($control) as $range) {
                        $query->orWhere(fn ($inRange) => $inRange
                            ->where('chart_accounts.parent_id', $control->id)
                            ->whereRaw('chart_accounts.code + 0 BETWEEN ? AND ?', $range));
                    }
                }
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('chart_accounts as party_children')
                    ->whereColumn('party_children.parent_id', 'chart_accounts.id');
            });

        return Party::query()->whereIn('id', $activeAccountPartyIds);
    }

    private function assertRangeConfigured(ChartAccount $parent): void
    {
        if ($this->blocks()->rangesOf($parent) === []) {
            throw ValidationException::withMessages([
                'account_code' => 'Configure a valid account range for '.$parent->party_type.' contacts.',
            ]);
        }
    }

    private function blocks(): AccountCodeBlocks
    {
        return app(AccountCodeBlocks::class);
    }

    /**
     * Keep the party's opening balance journal (Dr/Cr party, offset to Owner Capital)
     * in step with the opening balance saved on the party, so ledgers and the trial
     * balance both include it.
     */
    public function syncOpeningBalance(Party $party): void
    {
        DB::transaction(function () use ($party): void {
            $journal = JournalEntry::query()->where('source_party_id', $party->id)->lockForUpdate()->first();
            $amount = round((float) $party->opening_balance, 2);
            $partyAccount = $this->ensurePartyAccount($party);
            $isDebit = $party->type === 'Buyer' ? $amount > 0 : $amount < 0;
            $debit = $isDebit ? abs($amount) : 0.0;
            $credit = $isDebit ? 0.0 : abs($amount);

            if ($journal) {
                $partyLine = $journal->lines()->where('chart_account_id', $partyAccount->id)->first();
                if ($partyLine && round((float) $partyLine->debit, 2) === $debit && round((float) $partyLine->credit, 2) === $credit) {
                    return;
                }
            } elseif ($amount === 0.0) {
                return;
            }

            $entryDate = $journal?->entry_date ?? now()->startOfYear();
            app(YearEndProfitDistributionService::class)->assertDateOpen($entryDate);
            if ($amount === 0.0) {
                $journal->delete();

                return;
            }

            $capital = $this->activePostingAccount('owner_capital');
            $journal = JournalEntry::query()->updateOrCreate(
                ['source_party_id' => $party->id],
                [
                    'source_business_entry_id' => null,
                    'entry_date' => $entryDate,
                    'reference' => 'OPENING-'.$partyAccount->code,
                    'description' => 'Party opening balance',
                    'posted_at' => now(),
                ],
            );
            $journal->lines()->delete();
            $journal->lines()->createMany([
                ['chart_account_id' => $partyAccount->id, 'description' => 'Opening balance', 'debit' => $debit, 'credit' => $credit],
                ['chart_account_id' => $capital->id, 'description' => 'Opening balance offset', 'debit' => $credit, 'credit' => $debit],
            ]);
        });
    }

    public function activePostingAccount(string $role): ChartAccount
    {
        $account = ChartAccount::query()
            ->where('posting_role', $role)
            ->where('is_active', true)
            ->withCount('children')
            ->first();

        if (! $account || $account->party_type || $account->posting_role === 'partner_current_accounts' || $account->children_count > 0) {
            throw ValidationException::withMessages([
                'posting_role' => 'Configure an active leaf account for the '.$role.' posting role before posting this transaction.',
            ]);
        }

        return $account;
    }

    public function activePartyAccount(Party $party): ChartAccount
    {
        $account = $this->ensurePartyAccount($party)->loadCount('children');
        $parent = $account->parent;
        if (! $parent || $parent->party_type !== $this->ledgerTypeFor($party)) {
            throw ValidationException::withMessages([
                'party_id' => 'The selected party account is not under its configured control account.',
            ]);
        }

        if (! $account->is_active || $account->children_count > 0 || ! $this->blocks()->contains($parent, $account->code)) {
            throw ValidationException::withMessages([
                'party_id' => 'The selected party account is inactive or is not a posting-level account.',
            ]);
        }

        return $account;
    }
}
