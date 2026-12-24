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
     * The control account type a party's ledger lives under. A broker account linked
     * to a main party (its separate brokerage account) lives under Brokery Khata.
     */
    public function ledgerTypeFor(Party $party): string
    {
        return $party->type === 'Broker' && $party->main_party_id
            ? ChartAccount::BROKERAGE_LEDGER
            : $party->type;
    }

    public function ensurePartyAccount(Party $party, ?string $requestedCode = null): ChartAccount
    {
        if (! in_array($party->type, ChartAccount::SELECTABLE_PARTY_TYPES, true)) {
            throw ValidationException::withMessages(['type' => 'This contact type cannot receive an account code.']);
        }
        $ledgerType = $this->ledgerTypeFor($party);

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

            [$start, $end] = $this->configuredRange($parent);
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
                if ($account->code < $start || $account->code > $end) {
                    throw ValidationException::withMessages([
                        'account_code' => 'The party ledger code is outside its configured control account range.',
                    ]);
                }
                $account->update(['name' => $party->name]);
                $party->updateQuietly(['account_code' => $account->code]);

                return $account->fresh();
            }

            $code = $requestedCode ?? $this->nextCode($start, $end, $ledgerType);
            if ($code < $start || $code > $end) {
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
        $controls = ChartAccount::query()
            ->whereNotNull('party_type')
            ->where('is_active', true)
            ->get(['party_type', 'party_code_start', 'party_code_end'])
            ->keyBy('party_type');
        $usedCodes = ChartAccount::query()->pluck('code')->flip();
        $availableCodes = [];

        foreach ($partyTypes as $partyType) {
            if (! in_array($partyType, ChartAccount::SELECTABLE_PARTY_TYPES, true)) {
                continue;
            }

            $control = $controls->get($partyType);
            if (! $control
                || ! is_string($control->party_code_start)
                || ! preg_match('/^[1-9][0-9]{3,4}$/', $control->party_code_start)
                || ! is_string($control->party_code_end)
                || ! preg_match('/^[1-9][0-9]{3,4}$/', $control->party_code_end)
                || $control->party_code_start > $control->party_code_end) {
                continue;
            }

            for ($code = (int) $control->party_code_start; $code <= (int) $control->party_code_end; $code++) {
                $formattedCode = (string) $code;
                if (! $usedCodes->has($formattedCode)) {
                    $availableCodes[$partyType][] = $formattedCode;
                }
            }
        }

        return $availableCodes;
    }

    public function partyTypeForCode(string $code): ?string
    {
        if (! preg_match('/^[1-9][0-9]{3,4}$/', $code)) {
            return null;
        }

        return ChartAccount::query()
            ->whereIn('party_type', ChartAccount::SELECTABLE_PARTY_TYPES)
            ->where('is_active', true)
            ->where('party_code_start', '<=', $code)
            ->where('party_code_end', '>=', $code)
            ->value('party_type');
    }

    /**
     * @return Builder<Party>
     */
    public function activePartyQuery(): Builder
    {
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
                    ->orWhere(fn ($brokerage) => $brokerage->whereNotNull('parties.main_party_id')
                        ->where('parties.type', 'Broker')
                        ->where('party_controls.party_type', ChartAccount::BROKERAGE_LEDGER));
            })
            ->whereColumn('chart_accounts.code', '>=', 'party_controls.party_code_start')
            ->whereColumn('chart_accounts.code', '<=', 'party_controls.party_code_end')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('chart_accounts as party_children')
                    ->whereColumn('party_children.parent_id', 'chart_accounts.id');
            });

        return Party::query()->whereIn('id', $activeAccountPartyIds);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function configuredRange(ChartAccount $parent): array
    {
        $start = $parent->party_code_start;
        $end = $parent->party_code_end;
        if (! is_string($start) || ! preg_match('/^[1-9][0-9]{3,4}$/', $start)
            || ! is_string($end) || ! preg_match('/^[1-9][0-9]{3,4}$/', $end)
            || $start > $end) {
            throw ValidationException::withMessages([
                'account_code' => 'Configure a valid account range for '.$parent->party_type.' contacts.',
            ]);
        }

        return [$start, $end];
    }

    private function nextCode(string $start, string $end, string $partyType): string
    {
        $lastUsedCode = ChartAccount::query()
            ->whereBetween('code', [$start, $end])
            ->lockForUpdate()
            ->max('code');
        $nextCode = max((int) $start, (int) ($lastUsedCode ?? ((int) $start - 1)) + 1);

        if ($nextCode > (int) $end) {
            throw ValidationException::withMessages([
                'type' => 'Range full for '.$partyType,
            ]);
        }

        return (string) $nextCode;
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
        [$start, $end] = $this->configuredRange($parent);

        if (! $account->is_active || $account->children_count > 0 || $account->code < $start || $account->code > $end) {
            throw ValidationException::withMessages([
                'party_id' => 'The selected party account is inactive or is not a posting-level account.',
            ]);
        }

        return $account;
    }
}
