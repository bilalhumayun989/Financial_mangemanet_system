<?php

namespace App\Http\Controllers;

use App\Models\Party;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartyController extends Controller
{
    public function index(Request $request): View
    {
        $typeFilter = in_array($request->query('type'), ['Buyer', 'Supplier', 'Broker'], true) ? $request->query('type') : null;
        $parties = Party::query()
            ->when($typeFilter, fn ($query) => $query->where('type', $typeFilter))
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('account_code', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('city', 'like', $term));
            })
            ->orderBy('name')->get();

        return view('parties.index', compact('parties', 'typeFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $party = Party::create($this->validated($request));

        return redirect()->route('parties.index', ['type' => $party->type])->with('success', "{$party->name} saved.")->with('selected_party', $party->id);
    }

    public function update(Request $request, Party $party): RedirectResponse
    {
        $party->update($this->validated($request));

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
            'account_code' => ['nullable', 'string', 'max:20', 'unique:parties,account_code'.($request->route('party') ? ','.$request->route('party')->id : '')],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'numeric', 'min:-999999999', 'max:999999999'],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['credit_limit'] = $data['credit_limit'] ?? 0;

        return $data;
    }
}
