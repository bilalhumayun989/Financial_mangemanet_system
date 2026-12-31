<?php

namespace App\Accounting;

use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\Party;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;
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

    /**
     * Every header of the chart a new account can be opened under: the party headers first (so
     * "broker" finds Brokers before a broker expense), then the others, then headers inside headers. Each one
     * carries "next_code", its next free codes in "free_codes", and "code_owner_id": the header whose
     * number range it uses (a header inside another header shares that header's range).
     *
     * @return Collection<int, ChartAccount>
     */
    public function accountHeaders(): Collection
    {
        $usedCodes = $this->blocks()->usedCodes();

        return ChartAccount::query()
            ->with('parent.parent')
            ->whereNull('party_id')
            ->where('is_active', true)
            ->where(fn (Builder $header) => $header->whereNull('parent_id')->orWhereHas('children'))
            ->whereDoesntHave('journalLines')
            ->orderByCode()
            ->get()
            ->filter(fn (ChartAccount $header): bool => $this->blocks()->rangesOf($this->blocks()->ownerOf($header)) !== [])
            ->each(function (ChartAccount $header) use ($usedCodes): void {
                $owner = $this->blocks()->ownerOf($header);
                $nextCode = $this->blocks()->peekNextCode($owner, $usedCodes);
                $header->setAttribute('code_owner_id', $owner->id);
                $header->setAttribute('next_code', $nextCode);
                $header->setAttribute('free_codes', array_slice($this->blocks()->freeCodes($owner, $usedCodes), 0, 50) ?: [$nextCode]);
            })
            ->sortBy(fn (ChartAccount $header): int => match (true) {
                $header->party_type !== null => 0,
                $header->parent_id === null => 1,
                default => 2,
            })
            ->values();
    }

    /**
     * Opens an ordinary account (loan, capital, expense, partner…) under a header from accountHeaders().
     */
    public function openAccountUnder(ChartAccount $header, string $name, ?string $code = null, ?string $profitShare = null): ChartAccount
    {
        return DB::transaction(function () use ($header, $name, $code, $profitShare): ChartAccount {
            $owner = ChartAccount::query()->lockForUpdate()->findOrFail($this->blocks()->ownerOf($header)->id);
            $nextCode = $this->blocks()->peekNextCode($owner);
            $code ??= $nextCode;
            if ($code !== $nextCode && ! $this->blocks()->contains($owner, $code)) {
                throw ValidationException::withMessages([
                    'account_code' => "Code {$code} does not belong to {$header->code} · {$header->name}. Choose a code of that header.",
                ]);
            }
            if (ChartAccount::query()->where('code', $code)->exists()) {
                throw ValidationException::withMessages([
                    'account_code' => 'That account code is no longer available. Choose another code.',
                ]);
            }
            $this->blocks()->openBlockFor($owner, $code);

            return ChartAccount::query()->create([
                'code' => $code,
                'name' => $name,
                'category' => $header->category,
                // A header can mix both sides (Drawings), so follow the accounts already in it.
                'normal_balance' => $header->children()->orderByCode()->value('normal_balance') ?? $header->normal_balance,
                'parent_id' => $header->id,
                'profit_share_percentage' => $profitShare,
                'is_active' => true,
                'is_system' => false,
                'sort_order' => (int) $code,
            ]);
        });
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

    /**
     * Chart accounts that can be used in any party box: every active account that takes entries,
     * except party ledgers (they are parties already) and the year-end closing accounts.
     *
     * @return Builder<ChartAccount>
     */
    public function choosableAccountQuery(): Builder
    {
        return ChartAccount::query()
            ->with('parent')
            ->where('is_active', true)
            ->whereNull('party_id')
            ->whereNull('party_type')
            ->whereHas('parent', fn (Builder $parent) => $parent->whereNull('party_type'))
            ->whereDoesntHave('children')
            ->where(fn (Builder $role) => $role->whereNull('posting_role')
                ->orWhereNotIn('posting_role', [...ChartAccount::SYSTEM_CONTROLLED_CLOSING_ROLES, 'partner_current_accounts']))
            ->orderByCode();
    }

    /**
     * The choosable accounts in the shape of a party. An account no voucher has used yet has the
     * id "account-<id>"; accountPartyId() turns that into a party when the voucher is saved.
     *
     * @return Collection<int, Fluent>
     */
    public function accountPartyOptions(): Collection
    {
        return $this->choosableAccountQuery()->with('accountParty')->get()->toBase()
            ->map(fn (ChartAccount $account): Fluent => new Fluent([
                'id' => $account->accountParty->id ?? 'account-'.$account->id,
                'account_code' => $account->code,
                'name' => $account->name,
                'type' => $account->kindLabel(),
            ]));
    }

    /**
     * Finds or creates the party record that stands for a chart account.
     */
    public function partyForAccount(int $chartAccountId, string $field = 'party_id'): Party
    {
        return DB::transaction(function () use ($chartAccountId, $field): Party {
            $account = $this->choosableAccountQuery()->lockForUpdate()->find($chartAccountId);
            if (! $account) {
                throw ValidationException::withMessages([
                    $field => 'That account is inactive or is a group. Choose another account from the list.',
                ]);
            }

            $party = $account->accountParty ?? (new Party)->ledgerAccount()->associate($account);
            $party->fill(['type' => ChartAccount::ACCOUNT_PARTY_TYPE, 'name' => $account->name, 'account_code' => $account->code])->save();

            return $party;
        });
    }

    /**
     * Keeps the party record of a chart account in step after the account is renamed or renumbered.
     */
    public function syncAccountParty(ChartAccount $account): void
    {
        $party = $account->accountParty()->first();
        if (! $party) {
            return;
        }

        $party->update(['name' => $account->name, 'account_code' => $account->code]);
        BusinessEntry::query()->where('invoice_party_id', $party->id)->update(['invoice_name' => $party->name]);
        BusinessEntry::query()->where('sold_to_party_id', $party->id)->update(['sold_to' => $party->name]);
    }

    /**
     * The next free codes of every chart group a new account can be opened in, by kind and group.
     *
     * @return array<string, list<string>>
     */
    public function availableAccountCodes(): array
    {
        $usedCodes = $this->blocks()->usedCodes();

        return $this->openGroups()
            ->mapWithKeys(fn (ChartAccount $group): array => [
                $group->kindLabel() => array_slice($this->blocks()->freeCodes($group, $usedCodes), 0, 50),
            ])
            ->filter()
            ->all();
    }

    /**
     * Opens a new account in the chart group that owns this code. Returns null when no group does.
     */
    public function openAccountForCode(string $code, string $name): ?Party
    {
        return DB::transaction(function () use ($code, $name): ?Party {
            $group = $this->openGroups()->first(fn (ChartAccount $group): bool => $this->blocks()->contains($group, $code));
            if (! $group) {
                return null;
            }
            if (ChartAccount::query()->where('code', $code)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'account_code' => 'That account code is no longer available. Choose another code.',
                ]);
            }

            $account = ChartAccount::query()->create([
                'code' => $code,
                'name' => $name,
                'category' => $group->category,
                // A group can mix both sides (Drawings), so follow the accounts already in it.
                'normal_balance' => $group->children()->orderByCode()->value('normal_balance') ?? $group->normal_balance,
                'parent_id' => $group->id,
                'is_active' => true,
                'is_system' => false,
                'sort_order' => (int) $code,
            ]);

            return $this->partyForAccount($account->id);
        });
    }

    /**
     * The bank accounts a cash voucher can use: "Cash at Bank" and every account under the same header,
     * except Cash in Hand and Cheques on Hand.
     *
     * @return Collection<int, ChartAccount>
     */
    public function bankAccounts(): Collection
    {
        $headerId = ChartAccount::query()->where('posting_role', 'cash_at_bank')->value('parent_id');

        return $headerId === null ? collect() : $this->choosableAccountQuery()->where('parent_id', $headerId)
            ->where(fn (Builder $role) => $role->whereNull('posting_role')->orWhere('posting_role', 'cash_at_bank'))
            ->get()->toBase();
    }

    /**
     * The code a new bank gets when no other code is typed.
     */
    public function nextBankCode(): ?string
    {
        $header = $this->bankHeader();

        return $header ? $this->blocks()->peekNextCode($this->blocks()->ownerOf($header)) : null;
    }

    private function bankHeader(): ?ChartAccount
    {
        return ChartAccount::query()->where('posting_role', 'cash_at_bank')->first()?->parent;
    }

    /**
     * Opens the ledger of a new bank next to "Cash at Bank", with the typed code or the next free one.
     */
    public function openBankAccount(string $name, ?string $code = null): ChartAccount
    {
        return DB::transaction(function () use ($name, $code): ChartAccount {
            $header = $this->bankHeader();
            if (! $header) {
                throw ValidationException::withMessages(['name' => 'Put the Cash at Bank account under a header in the Chart of Accounts first.']);
            }
            ChartAccount::query()->lockForUpdate()->find($header->id);
            $isSaved = $header->children()->get()->contains(fn (ChartAccount $account): bool => mb_strtolower($account->name) === mb_strtolower($name));
            if ($isSaved) {
                throw ValidationException::withMessages(['name' => "“{$name}” is already saved. Choose it from the list."]);
            }

            return $this->openAccountUnder($header, $name, $code);
        });
    }

    /**
     * The account a payment method moves. Bank without a chosen bank is "Cash at Bank".
     */
    public function paymentAccount(?string $method, ?int $bankAccountId, string $bankField = 'bank_account_id'): ChartAccount
    {
        if ($method === 'Bank' && $bankAccountId) {
            return $this->bankAccounts()->firstWhere('id', $bankAccountId)
                ?? throw ValidationException::withMessages([$bankField => 'Choose a bank from the list.']);
        }

        return $this->activePostingAccount(match ($method) {
            'Cash' => 'cash_in_hand',
            'Cheque' => 'cheque_on_hand',
            'Bank' => 'cash_at_bank',
            default => throw ValidationException::withMessages([
                'payment_method' => 'Choose Cash, Cheque or Bank before posting this voucher.',
            ]),
        });
    }

    /**
     * Stops a voucher from posting to the same account on both sides.
     *
     * @param  list<string>  $automaticRoles  the accounts this voucher posts to by itself
     */
    public function assertNotAutomaticSide(ChartAccount $account, array $automaticRoles, string $field = 'party_id'): void
    {
        if ($account->posting_role && in_array($account->posting_role, $automaticRoles, true)) {
            throw ValidationException::withMessages([
                $field => "{$account->code} · {$account->name} is already the other side of this entry. Choose a different account.",
            ]);
        }
    }

    /**
     * Top-level groups that take ordinary accounts. Party groups have their own codes, and partner
     * accounts need a profit share, so they are opened from the Chart of Accounts.
     *
     * @return Collection<int, ChartAccount>
     */
    private function openGroups(): Collection
    {
        return ChartAccount::query()
            ->whereNull('parent_id')
            ->whereNull('party_type')
            ->whereNull('posting_role')
            ->where('is_active', true)
            ->whereDoesntHave('journalLines')
            ->orderByCode()
            ->get()
            ->toBase();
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
        if ($party->chart_account_id) {
            return $this->choosableAccountQuery()->find($party->chart_account_id)
                ?? throw ValidationException::withMessages([
                    'party_id' => "The account {$party->account_code} · {$party->name} is inactive or is a group. Choose another account.",
                ]);
        }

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
