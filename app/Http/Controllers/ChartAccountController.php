<?php

namespace App\Http\Controllers;

use App\Models\ChartAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChartAccountController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->validateHierarchy($data, null, $request->boolean('is_active'));

        DB::transaction(function () use ($data, $request): void {
            ChartAccount::query()->create([
                ...$data,
                'is_active' => $request->boolean('is_active'),
                'is_system' => false,
                'sort_order' => (int) $data['code'],
            ]);
        });

        return redirect()->route('accounts.report', 'chart-of-accounts')->with('success', 'Account created.');
    }

    public function update(Request $request, ChartAccount $chartAccount): RedirectResponse
    {
        $data = $this->validated($request, $chartAccount);
        $this->validateHierarchy($data, $chartAccount, $request->boolean('is_active'));

        if ($chartAccount->children()->exists() && ($data['posting_role'] ?? null)) {
            throw ValidationException::withMessages([
                'posting_role' => 'Parent accounts cannot have posting roles. Assign the role to an active leaf account.',
            ]);
        }

        if ($chartAccount->party_id) {
            $data['name'] = $chartAccount->name;
            $data['parent_id'] = $chartAccount->parent_id;
            $data['category'] = $chartAccount->category;
            $data['normal_balance'] = $chartAccount->normal_balance;
            $data['party_type'] = null;
            $data['posting_role'] = null;
        }

        DB::transaction(function () use ($chartAccount, $data, $request): void {
            $chartAccount->update([
                ...$data,
                'is_active' => $request->boolean('is_active'),
                'sort_order' => (int) $data['code'],
            ]);

            if ($chartAccount->party) {
                $chartAccount->party->updateQuietly(['account_code' => $chartAccount->code]);
            }
        });

        return redirect()->route('accounts.report', 'chart-of-accounts')->with('success', 'Account updated.');
    }

    private function validated(Request $request, ?ChartAccount $chartAccount = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'regex:/^[1-9][0-9]{3}$/',
                Rule::unique('chart_accounts', 'code')->ignore($chartAccount),
            ],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(ChartAccount::CATEGORIES))],
            'normal_balance' => ['required', Rule::in(['debit', 'credit'])],
            'parent_id' => ['nullable', 'integer', 'exists:chart_accounts,id'],
            'party_type' => [
                'nullable',
                Rule::in(array_keys(ChartAccount::PARTY_TYPES)),
                Rule::unique('chart_accounts', 'party_type')->ignore($chartAccount),
            ],
            'posting_role' => [
                'nullable',
                Rule::in(array_keys(ChartAccount::POSTING_ROLES)),
                Rule::unique('chart_accounts', 'posting_role')->ignore($chartAccount),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateHierarchy(array $data, ?ChartAccount $chartAccount, bool $isActive): void
    {
        $categoryDigit = array_search($data['category'], array_keys(ChartAccount::CATEGORIES), true) + 1;
        if ((int) $data['code'][0] !== $categoryDigit) {
            throw ValidationException::withMessages([
                'code' => 'The first digit of the account code must match its main account category.',
            ]);
        }

        $role = $data['posting_role'] ?? null;
        if ($role && ChartAccount::POSTING_ROLE_CATEGORIES[$role] !== $data['category']) {
            throw ValidationException::withMessages([
                'posting_role' => 'The automatic posting role must match the account category.',
            ]);
        }

        $partyType = $data['party_type'] ?? null;
        if ($partyType && ChartAccount::PARTY_TYPES[$partyType] !== $data['category']) {
            throw ValidationException::withMessages([
                'party_type' => 'The party control account category must match the party type.',
            ]);
        }

        $parent = ! empty($data['parent_id']) ? ChartAccount::query()->findOrFail($data['parent_id']) : null;
        if ($parent && $parent->category !== $data['category']) {
            throw ValidationException::withMessages([
                'parent_id' => 'An account must have a parent in the same main account category.',
            ]);
        }

        while ($parent) {
            if ($chartAccount && $parent->id === $chartAccount->id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'An account cannot be moved under itself or one of its descendants.',
                ]);
            }
            $parent = $parent->parent;
        }

        if (($data['posting_role'] ?? null) && $chartAccount?->children()->exists()) {
            throw ValidationException::withMessages([
                'posting_role' => 'Parent accounts cannot have posting roles. Assign the role to an active leaf account.',
            ]);
        }

        if ($partyType && ($data['posting_role'] ?? null)) {
            throw ValidationException::withMessages([
                'party_type' => 'A party control account cannot also have an automatic posting role.',
            ]);
        }

        if ($partyType && $chartAccount?->party_id) {
            throw ValidationException::withMessages([
                'party_type' => 'A party subledger cannot be a party control account.',
            ]);
        }

        if ($chartAccount
            && $chartAccount->party_type !== $partyType
            && $chartAccount->children()->whereNotNull('party_id')->exists()) {
            throw ValidationException::withMessages([
                'party_type' => 'Reassign or remove linked party subledgers before changing this control account type.',
            ]);
        }

        if ($chartAccount?->children()->exists() && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Deactivate active child accounts before deactivating this parent account.',
            ]);
        }

        if ($chartAccount?->children()->where('category', '!=', $data['category'])->exists()) {
            throw ValidationException::withMessages([
                'category' => 'An account category cannot change while it has children in another category.',
            ]);
        }

        if ($chartAccount?->journalLines()->exists()
            && ($chartAccount->category !== $data['category'] || $chartAccount->normal_balance !== $data['normal_balance'])) {
            throw ValidationException::withMessages([
                'category' => 'The category or normal balance cannot change after transactions have posted to this account.',
            ]);
        }
    }
}
