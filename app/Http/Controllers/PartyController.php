<?php

namespace App\Http\Controllers;

use App\Accounting\ChartAccountService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\Party;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PartyController extends Controller
{
    public function index(Request $request, ChartAccountService $accounts): View
    {
        $typeFilter = in_array($request->query('type'), ['Buyer', 'Supplier', 'Broker'], true) ? $request->query('type') : null;
        $parties = Party::query()
            ->contacts()
            ->with(['brokerAccount', 'chartAccount'])
            ->whereNull('main_party_id')
            ->when($typeFilter === 'Broker', function ($query) {
                $query->where(fn ($query) => $query->where('type', 'Broker')->orWhereHas('brokerAccount'));
            }, function ($query) use ($typeFilter) {
                if ($typeFilter) {
                    $query->where('type', $typeFilter);
                }
            })
            ->orderBy('name')->get();

        $availablePartyCodes = $accounts->availablePartyCodes();

        $accountHeaders = $accounts->accountHeaders();
        // Typing the name or code of any account in the chart finds the header it sits under.
        $chartAccounts = ChartAccount::query()->with('parent')
            ->whereNull('party_id')
            ->whereIn('parent_id', $accountHeaders->pluck('id'))
            ->whereNotIn('id', $accountHeaders->pluck('id'))
            ->orderByCode()->get();

        return view('parties.index', compact('parties', 'typeFilter', 'availablePartyCodes', 'accountHeaders', 'chartAccounts'));
    }

    public function store(Request $request, ChartAccountService $accounts): RedirectResponse
    {
        $header = $request->filled('account_header')
            ? $accounts->accountHeaders()->firstWhere('id', (int) $request->input('account_header'))
            : null;
        if ($request->filled('account_header') && ! $header) {
            throw ValidationException::withMessages(['account_header' => 'Choose a header from the list.']);
        }

        $mainPartyName = $this->brokerageShortcutName($request->input('name'));
        if ($mainPartyName === null && $header?->party_type === ChartAccount::BROKERAGE_LEDGER) {
            $mainPartyName = trim($request->validate(['name' => ['required', 'string', 'max:148']])['name']);
        }
        if ($mainPartyName !== null) {
            $brokerage = $this->openBrokerageAccount($mainPartyName, $accounts, $request->validate($this->contactRules()));

            return redirect()->route('parties.index', ['type' => 'Broker'])
                ->with('success', "{$brokerage->name} brokerage account is ready (A/C {$brokerage->account_code}).")
                ->with('selected_party', $brokerage->main_party_id ?? $brokerage->id);
        }

        if ($header && $header->party_type === null) {
            return $this->storeChartAccount($request, $header, $accounts);
        }
        if ($header && ! $request->filled('account_code')) {
            $request->merge(['account_code' => $header->next_code]);
        }
        $data = $this->validated($request, true);
        $accountCode = $data['account_code'];
        $type = $accounts->partyTypeForCode($accountCode);
        if ($header && $type && $type !== $header->party_type) {
            throw ValidationException::withMessages([
                'account_code' => "Code {$accountCode} does not belong to {$header->code} · {$header->name}. Choose a code of that header.",
            ]);
        }
        if (! $type) {
            throw ValidationException::withMessages([
                'account_code' => 'Choose an available code from a configured active party range.',
            ]);
        }

        $data['type'] = $type;
        $data['set_as_broker'] = $type !== 'Broker' && $request->boolean('set_as_broker');
        $party = $this->createParty($data, $accounts, $accountCode);

        return redirect()->route('parties.index', ['type' => $party->type])->with('success', "{$party->name} saved.")->with('selected_party', $party->id);
    }

    /**
     * A header that holds no parties (loan, capital, expense…) gets an ordinary chart account.
     */
    private function storeChartAccount(Request $request, ChartAccount $header, ChartAccountService $accounts): RedirectResponse
    {
        $isPartner = $header->posting_role === 'partner_current_accounts';
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'account_code' => ['nullable', 'regex:/^[1-9][0-9]{3,4}$/'],
            'profit_share_percentage' => [$isPartner ? 'required' : 'exclude', 'numeric', 'min:0', 'max:100'],
        ]);
        $account = $accounts->openAccountUnder($header, trim($data['name']), $data['account_code'] ?? null, $data['profit_share_percentage'] ?? null);

        return redirect()->route('parties.index')
            ->with('success', "{$account->name} saved under {$header->code} · {$header->name} (A/C {$account->code}).")
            ->with('saved_account', $account->id);
    }

    public function quickStore(Request $request, ChartAccountService $accounts): JsonResponse
    {
        $mainPartyName = $this->brokerageShortcutName($request->input('name'));
        if ($mainPartyName !== null) {
            return $this->partyJson($this->openBrokerageAccount($mainPartyName, $accounts));
        }

        if ($request->filled('account_code')) {
            $data = $this->validated($request, true);
            $accountCode = $data['account_code'];
            $type = $accounts->partyTypeForCode($accountCode);
            $party = $type ? null : $accounts->openAccountForCode($accountCode, trim($data['name']));
            if ($party) {
                return $this->partyJson($party);
            }
            if (! $type) {
                throw ValidationException::withMessages([
                    'account_code' => 'Choose an available code from a configured active party range.',
                ]);
            }

            $data['type'] = $type;
            $data['set_as_broker'] = false;
            $party = $this->createParty($data, $accounts, $accountCode);
        } else {
            $party = $this->createParty($this->validated($request), $accounts);
        }

        return $this->partyJson($party);
    }

    /**
     * Find or create the brokerage account of "b.ali" / "B. Ali" / "ali". A party Ali is not required.
     */
    public function brokerageAccount(Request $request, ChartAccountService $accounts): JsonResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:160']]);
        $typedName = (string) $validated['name'];

        return $this->partyJson($this->openBrokerageAccount($this->brokerageShortcutName($typedName) ?? trim($typedName), $accounts));
    }

    private function partyJson(Party $party): JsonResponse
    {
        return response()->json([
            'party' => [
                'id' => $party->id,
                'name' => $party->name,
                'type' => $party->ledgerAccount?->kindLabel() ?? $party->type,
                'account_code' => $party->account_code,
                'main_party_id' => $party->main_party_id,
            ],
        ], 201);
    }

    /**
     * "b.ali" or "B. Ali" means "the brokerage account of Ali"; returns "ali", or null for a normal name.
     */
    private function brokerageShortcutName(mixed $name): ?string
    {
        if (! is_string($name) || ! preg_match('/^\s*b\.\s*(\S.*)$/iu', $name, $matches)) {
            return null;
        }

        return trim($matches[1]);
    }

    /**
     * Opens "B.<name>" under Brokery Khata. It is linked to the party of that name when exactly one
     * exists; otherwise it is opened on its own, with the contact details that were typed.
     *
     * @param  array<string, mixed>  $details
     */
    private function openBrokerageAccount(string $mainPartyName, ChartAccountService $accounts, array $details = []): Party
    {
        $mainParties = Party::query()
            ->contacts()
            ->whereNull('main_party_id')
            ->where('type', '!=', 'Broker')
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($mainPartyName))])
            ->get();
        if ($mainParties->count() === 1) {
            $mainParty = $mainParties->first();

            return DB::transaction(function () use ($mainParty, $accounts): Party {
                $this->syncBrokerAccount($mainParty, true, $accounts);
                $brokerage = $mainParty->brokerAccount()->firstOrFail();
                $accounts->ensurePartyAccount($brokerage);

                return $brokerage->fresh();
            });
        }

        $existing = Party::query()->unlinkedBrokerageOf($mainPartyName)->get()
            ->concat(Party::query()->where('type', 'Broker')->whereIn('main_party_id', $mainParties->modelKeys())->get());
        if ($existing->count() > 1) {
            throw ValidationException::withMessages([
                'name' => "There is more than one brokerage account for \"{$mainPartyName}\" already: ".$existing->pluck('account_code')->implode(', ').'. Choose the right one by its code.',
            ]);
        }
        if ($existing->isNotEmpty()) {
            return $existing->first();
        }

        $name = 'B.'.Str::ucfirst($mainPartyName);
        if (mb_strlen($name) > 150) {
            throw ValidationException::withMessages(['name' => 'The name must not be longer than 148 characters.']);
        }

        return DB::transaction(function () use ($name, $details, $accounts): Party {
            $brokerage = Party::create([
                ...$details,
                'type' => 'Broker',
                'name' => $name,
                'opening_balance' => $details['opening_balance'] ?? 0,
                'credit_limit' => $details['credit_limit'] ?? 0,
            ]);
            $accounts->openBrokerageLedger($brokerage);
            $brokerage = $brokerage->fresh();
            $accounts->syncOpeningBalance($brokerage);

            return $brokerage;
        });
    }

    public function update(Request $request, Party $party, ChartAccountService $accounts): RedirectResponse
    {
        abort_if($party->chart_account_id !== null, 404);
        $data = $this->validated($request);
        if ($data['type'] !== $party->type) {
            throw ValidationException::withMessages([
                'type' => 'A party type cannot be changed after its ledger account has been created.',
            ]);
        }

        $setAsBroker = $data['set_as_broker'];
        unset($data['set_as_broker']);
        DB::transaction(function () use ($party, $data, $setAsBroker, $accounts): void {
            $party->update($data);
            $party->refresh();
            if ($party->wasChanged('name')) {
                BusinessEntry::query()->where('invoice_party_id', $party->id)->update(['invoice_name' => $party->name]);
                BusinessEntry::query()->where('sold_to_party_id', $party->id)->update(['sold_to' => $party->name]);
            }
            $this->syncBrokerAccount($party, $setAsBroker, $accounts);
            $accounts->ensurePartyAccount($party);
            $accounts->syncOpeningBalance($party);
            if ($party->brokerAccount) {
                $accounts->ensurePartyAccount($party->brokerAccount);
            }
        });

        return redirect()->route('parties.index', ['type' => $party->type])->with('success', "{$party->name} updated.")->with('selected_party', $party->id);
    }

    public function destroy(Party $party): RedirectResponse
    {
        abort_if($party->chart_account_id !== null, 404);
        $name = $party->name;
        $hasActivity = DB::transaction(function () use ($party): bool {
            $party = Party::query()->lockForUpdate()->findOrFail($party->id);
            $brokerAccount = $party->brokerAccount()->lockForUpdate()->first();
            $partyIds = collect([$party->id, $brokerAccount?->id])->filter()->values();
            $accounts = ChartAccount::query()->whereIn('party_id', $partyIds)->lockForUpdate()->get();
            $hasActivity = BusinessEntry::query()
                ->whereIn('party_id', $partyIds)
                ->orWhereIn('broker_id', $partyIds)
                ->orWhereIn('invoice_party_id', $partyIds)
                ->orWhereIn('sold_to_party_id', $partyIds)
                ->exists()
                || $accounts->contains(fn (ChartAccount $account): bool => $account->journalLines()
                    ->whereHas('journalEntry', fn ($journal) => $journal->whereNull('source_party_id'))
                    ->exists());

            $accounts->each(fn (ChartAccount $account) => $account->update(['is_active' => false]));
            if ($hasActivity) {
                return true;
            }

            $brokerAccount?->delete();
            $party->delete();

            return false;
        });

        return redirect()->route('parties.index')->with('success', $hasActivity
            ? "{$name} has transaction history and was deactivated to preserve its ledger."
            : "{$name} deleted. Its account code is retired and will not be reused.");
    }

    private function createParty(array $data, ChartAccountService $accounts, ?string $accountCode = null): Party
    {
        $setAsBroker = $data['set_as_broker'];
        unset($data['set_as_broker']);
        unset($data['account_code']);

        return DB::transaction(function () use ($data, $setAsBroker, $accounts, $accountCode): Party {
            $party = Party::create($data);
            // B.Ali may have been opened before Ali himself: the new party takes over that account.
            $setAsBroker = $setAsBroker || Party::query()->unlinkedBrokerageOf($party->name)->exists();
            $this->syncBrokerAccount($party, $setAsBroker, $accounts);
            $accounts->ensurePartyAccount($party, $accountCode);
            $accounts->syncOpeningBalance($party);
            if ($party->brokerAccount) {
                $accounts->ensurePartyAccount($party->brokerAccount);
            }

            return $party->fresh();
        });
    }

    private function validated(Request $request, bool $deriveTypeFromCode = false): array
    {
        $rules = [
            'type' => $deriveTypeFromCode ? ['nullable', 'in:Buyer,Broker,Supplier'] : ['required', 'in:Buyer,Broker,Supplier'],
            'name' => ['required', 'string', 'max:150'],
            ...$this->contactRules(),
            'set_as_broker' => ['sometimes', 'boolean'],
        ];
        if ($deriveTypeFromCode) {
            $rules['account_code'] = ['required', 'regex:/^[1-9][0-9]{3,4}$/'];
        }

        $data = $request->validate($rules);
        $data['set_as_broker'] = isset($data['type']) && $data['type'] !== 'Broker' && $request->boolean('set_as_broker');
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['credit_limit'] = $data['credit_limit'] ?? 0;

        return $data;
    }

    /**
     * @return array<string, list<string>>
     */
    private function contactRules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'numeric', 'min:-999999999', 'max:999999999'],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * A party's brokerage account is named "B.<party name>" so it never looks like the main account.
     */
    private static function brokerageName(Party $party): string
    {
        return 'B.'.$party->name;
    }

    private function syncBrokerAccount(Party $party, bool $setAsBroker, ChartAccountService $accounts): void
    {
        $brokerAccount = $party->brokerAccount()->first();
        if ($party->type === 'Broker') {
            return;
        }

        if ($setAsBroker) {
            if ($brokerAccount) {
                $brokerAccount->update(['name' => self::brokerageName($party)]);

                return;
            }

            $unlinkedAccount = Party::query()->unlinkedBrokerageOf($party->name)->first();
            if ($unlinkedAccount) {
                $unlinkedAccount->name = self::brokerageName($party);
                $unlinkedAccount->mainParty()->associate($party)->save();

                return;
            }

            $party->brokerAccount()->create([
                'type' => 'Broker',
                'name' => self::brokerageName($party),
                'opening_balance' => 0,
            ]);

            return;
        }

        if (! $brokerAccount) {
            return;
        }

        $hasLedgerActivity = BusinessEntry::query()
            ->where('party_id', $brokerAccount->id)
            ->orWhere('broker_id', $brokerAccount->id)
            ->exists();
        if ($hasLedgerActivity) {
            throw ValidationException::withMessages([
                'set_as_broker' => 'The broker commission account cannot be removed because it has ledger activity.',
            ]);
        }

        $brokerChartAccount = $accounts->ensurePartyAccount($brokerAccount);
        if ($brokerChartAccount->journalLines()->exists()) {
            throw ValidationException::withMessages([
                'set_as_broker' => 'The broker commission account cannot be removed because it has posted journal activity.',
            ]);
        }
        $brokerChartAccount->update(['is_active' => false]);
        $brokerAccount->delete();
    }
}
