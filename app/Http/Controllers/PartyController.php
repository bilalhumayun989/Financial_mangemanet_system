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
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PartyController extends Controller
{
    public function index(Request $request, ChartAccountService $accounts): View
    {
        $typeFilter = in_array($request->query('type'), ['Buyer', 'Supplier', 'Broker'], true) ? $request->query('type') : null;
        $parties = Party::query()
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

        return view('parties.index', compact('parties', 'typeFilter', 'availablePartyCodes'));
    }

    public function store(Request $request, ChartAccountService $accounts): RedirectResponse
    {
        $mainPartyName = $this->brokerageShortcutName($request->input('name'));
        if ($mainPartyName !== null) {
            $brokerage = $this->openBrokerageAccount($mainPartyName, $accounts);

            return redirect()->route('parties.index', ['type' => 'Broker'])
                ->with('success', "{$brokerage->name} brokerage account is ready (A/C {$brokerage->account_code}).")
                ->with('selected_party', $brokerage->main_party_id);
        }

        $data = $this->validated($request, true);
        $accountCode = $data['account_code'];
        $type = $accounts->partyTypeForCode($accountCode);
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
     * Find or create a main party's separate brokerage account from "b.ali" / "B. Ali" / "ali".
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
                'type' => $party->type,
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

    private function openBrokerageAccount(string $mainPartyName, ChartAccountService $accounts): Party
    {
        $mainParties = Party::query()
            ->whereNull('main_party_id')
            ->where('type', '!=', 'Broker')
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($mainPartyName))])
            ->get();
        if ($mainParties->isEmpty()) {
            throw ValidationException::withMessages([
                'name' => "No buyer or supplier named \"{$mainPartyName}\" was found. Save {$mainPartyName} first, then type b.{$mainPartyName} to open the brokerage account.",
            ]);
        }
        if ($mainParties->count() > 1) {
            throw ValidationException::withMessages([
                'name' => "More than one party is named \"{$mainPartyName}\". Open the right party on the Parties page and tick \"Set as Broker\".",
            ]);
        }

        $mainParty = $mainParties->first();

        return DB::transaction(function () use ($mainParty, $accounts): Party {
            $this->syncBrokerAccount($mainParty, true, $accounts);
            $brokerage = $mainParty->brokerAccount()->firstOrFail();
            $accounts->ensurePartyAccount($brokerage);

            return $brokerage->fresh();
        });
    }

    public function update(Request $request, Party $party, ChartAccountService $accounts): RedirectResponse
    {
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
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'numeric', 'min:-999999999', 'max:999999999'],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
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
