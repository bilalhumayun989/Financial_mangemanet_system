<?php

namespace App\Http\Controllers;

use App\Accounting\ChartAccountService;
use App\Models\BusinessEntry;
use App\Models\Party;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PartyController extends Controller
{
    public function index(Request $request): View
    {
        $typeFilter = in_array($request->query('type'), ['Buyer', 'Supplier', 'Broker'], true) ? $request->query('type') : null;
        $parties = Party::query()
            ->with('brokerAccount')
            ->whereNull('main_party_id')
            ->when($typeFilter === 'Broker', function ($query) {
                $query->where(fn ($query) => $query->where('type', 'Broker')->orWhereHas('brokerAccount'));
            }, function ($query) use ($typeFilter) {
                if ($typeFilter) {
                    $query->where('type', $typeFilter);
                }
            })
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('account_code', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('city', 'like', $term));
            })
            ->orderBy('name')->get();

        return view('parties.index', compact('parties', 'typeFilter'));
    }

    public function store(Request $request, ChartAccountService $accounts): RedirectResponse
    {
        $data = $this->validated($request);
        $setAsBroker = $data['set_as_broker'];
        unset($data['set_as_broker']);
        $party = DB::transaction(function () use ($data, $setAsBroker, $accounts): Party {
            $party = Party::create($data);
            $this->syncBrokerAccount($party, $setAsBroker, $accounts);
            $accounts->ensurePartyAccount($party);
            if ($party->brokerAccount) {
                $accounts->ensurePartyAccount($party->brokerAccount);
            }

            return $party;
        });

        return redirect()->route('parties.index', ['type' => $party->type])->with('success', "{$party->name} saved.")->with('selected_party', $party->id);
    }

    public function update(Request $request, Party $party, ChartAccountService $accounts): RedirectResponse
    {
        $data = $this->validated($request);
        $setAsBroker = $data['set_as_broker'];
        unset($data['set_as_broker']);
        DB::transaction(function () use ($party, $data, $setAsBroker, $accounts): void {
            $party->update($data);
            $party->refresh();
            $this->syncBrokerAccount($party, $setAsBroker, $accounts);
            $accounts->ensurePartyAccount($party);
            if ($party->brokerAccount) {
                $accounts->ensurePartyAccount($party->brokerAccount);
            }
        });

        return redirect()->route('parties.index', ['type' => $party->type])->with('success', "{$party->name} updated.")->with('selected_party', $party->id);
    }

    public function destroy(Party $party): RedirectResponse
    {
        $name = $party->name;
        $party->delete();

        return redirect()->route('parties.index')->with('success', "{$name} deleted.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', 'in:Buyer,Broker,Supplier'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'numeric', 'min:-999999999', 'max:999999999'],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'set_as_broker' => ['sometimes', 'boolean'],
        ]);
        $data['set_as_broker'] = $data['type'] !== 'Broker' && $request->boolean('set_as_broker');
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['credit_limit'] = $data['credit_limit'] ?? 0;

        return $data;
    }

    private function syncBrokerAccount(Party $party, bool $setAsBroker, ChartAccountService $accounts): void
    {
        $brokerAccount = $party->brokerAccount()->first();
        if ($party->type === 'Broker') {
            return;
        }

        if ($setAsBroker) {
            if ($brokerAccount) {
                $brokerAccount->update(['name' => $party->name]);

                return;
            }

            $party->brokerAccount()->create([
                'type' => 'Broker',
                'name' => $party->name,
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
        $brokerChartAccount->delete();
        $brokerAccount->delete();
    }
}
