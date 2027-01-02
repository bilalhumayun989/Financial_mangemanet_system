<?php

namespace App\Http\Controllers;

use App\Accounting\AccountCodeBlocks;
use App\Accounting\ChartAccountService;
use App\Models\ChartAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChartAccountController extends Controller
{
    public function store(Request $request, AccountCodeBlocks $blocks): RedirectResponse
    {
        DB::transaction(function () use ($request, $blocks): void {
            ChartAccount::query()->whereNotNull('party_type')->lockForUpdate()->get();
            $this->fillBlankCode($request, $blocks);
            $data = $this->validated($request);
            $this->validateHierarchy($data, null, $request->boolean('is_active'));
            $this->validatePartyRange($data, null);
            $this->validatePartnerAccount($data, null);
            $this->validateCodeNotReservedByPartyRange($data['code'], $blocks);
            $this->validateCodeNotReservedByPartnerRange($data['code'], $data, $blocks);
            $this->validateCodeBelongsToGroup($data, $blocks);

            ChartAccount::query()->create([
                ...$data,
                'is_active' => $request->boolean('is_active'),
                'is_system' => false,
                'sort_order' => (int) $data['code'],
            ]);
        });

        return redirect()->route('accounts.report', 'chart-of-accounts')->with('success', 'Account created.');
    }

    public function update(Request $request, ChartAccount $chartAccount, AccountCodeBlocks $blocks, ChartAccountService $accounts): RedirectResponse
    {
        DB::transaction(function () use ($request, $chartAccount, $blocks, $accounts): void {
            ChartAccount::query()->whereNotNull('party_type')->lockForUpdate()->get();
            $chartAccount = ChartAccount::query()->lockForUpdate()->findOrFail($chartAccount->id);
            $this->fillBlankCode($request, $blocks, $chartAccount);
            $data = $this->validated($request, $chartAccount);
            $this->validateHierarchy($data, $chartAccount, $request->boolean('is_active'));
            $this->validatePartyRange($data, $chartAccount);
            $this->validatePartnerAccount($data, $chartAccount);
            $this->validateCodeNotReservedByPartnerRange($data['code'], $data, $blocks, $chartAccount);

            $isPartySubledger = $chartAccount->party_id
                || ($chartAccount->is_system && $chartAccount->parent()->whereNotNull('party_type')->exists());
            $this->validateCodeNotReservedByPartyRange($data['code'], $blocks, $chartAccount);
            if (! $isPartySubledger) {
                $this->validateCodeBelongsToGroup($data, $blocks, $chartAccount);
            }
            if ($isPartySubledger && $data['code'] !== $chartAccount->code) {
                throw ValidationException::withMessages([
                    'code' => 'Party ledger codes are assigned automatically and cannot be changed manually.',
                ]);
            }

            if ($chartAccount->children()->exists()
                && ($data['posting_role'] ?? null)
                && $data['posting_role'] !== 'partner_current_accounts') {
                throw ValidationException::withMessages([
                    'posting_role' => 'Parent accounts cannot have posting roles. Assign the role to an active leaf account.',
                ]);
            }

            if ($isPartySubledger) {
                $data['name'] = $chartAccount->name;
                $data['parent_id'] = $chartAccount->parent_id;
                $data['category'] = $chartAccount->category;
                $data['normal_balance'] = $chartAccount->normal_balance;
                $data['party_type'] = null;
                $data['party_code_start'] = null;
                $data['party_code_end'] = null;
                $data['subaccount_code_start'] = null;
                $data['subaccount_code_end'] = null;
                $data['profit_share_percentage'] = null;
                $data['fixed_distribution_amount'] = null;
                $data['posting_role'] = null;
            }
 
            $chartAccount->update([
                ...$data,
                'is_active' => $request->boolean('is_active'),
                'sort_order' => (int) $data['code'],
            ]);

            if ($chartAccount->party) {
                $chartAccount->party->updateQuietly(['account_code' => $chartAccount->code]);
            }
            $accounts->syncAccountParty($chartAccount);
        });

        return redirect()->route('accounts.report', 'chart-of-accounts')->with('success', 'Account updated.');
    }

    private function validated(Request $request, ?ChartAccount $chartAccount = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'regex:/^[1-9][0-9]{3,4}$/',
                Rule::unique('chart_accounts', 'code')->ignore($chartAccount),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:60'],
            'category' => ['required', Rule::in(array_keys(ChartAccount::CATEGORIES))],
            'normal_balance' => ['required', Rule::in(['debit', 'credit'])],
            'parent_id' => ['nullable', 'integer', 'exists:chart_accounts,id'],
            'party_type' => [
                'nullable',
                Rule::in(array_keys(ChartAccount::PARTY_TYPES)),
                Rule::unique('chart_accounts', 'party_type')->ignore($chartAccount),
            ],
            'party_code_start' => ['nullable', 'regex:/^[1-9][0-9]{3,4}$/'],
            'party_code_end' => ['nullable', 'regex:/^[1-9][0-9]{3,4}$/'],
            'subaccount_code_start' => ['nullable', 'regex:/^[1-9][0-9]{3,4}$/'],
            'subaccount_code_end' => ['nullable', 'regex:/^[1-9][0-9]{3,4}$/'],
            'profit_share_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fixed_distribution_amount' => ['nullable', 'numeric', 'min:0'],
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
        $role = $data['posting_role'] ?? null;
        if ($role && ChartAccount::POSTING_ROLE_CATEGORIES[$role] !== $data['category']) {
            throw ValidationException::withMessages([
                'posting_role' => 'The automatic posting role must match the account category.',
            ]);
        }
        if ($role
            && isset(ChartAccount::POSTING_ROLE_NORMAL_BALANCES[$role])
            && ChartAccount::POSTING_ROLE_NORMAL_BALANCES[$role] !== $data['normal_balance']) {
            throw ValidationException::withMessages([
                'normal_balance' => 'The normal balance must match the configured posting role.',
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

        if ($parent && $parent->id !== $chartAccount?->parent_id && $parent->journalLines()->exists()) {
            throw ValidationException::withMessages([
                'parent_id' => 'This parent already has entries posted to it. Choose a group account without entries.',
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

        if (($data['posting_role'] ?? null)
            && $data['posting_role'] !== 'partner_current_accounts'
            && $chartAccount?->children()->exists()) {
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function validatePartyRange(array $data, ?ChartAccount $chartAccount): void
    {
        $partyType = $data['party_type'] ?? null;
        $start = $data['party_code_start'] ?? null;
        $end = $data['party_code_end'] ?? null;

        if (! $partyType) {
            if ($start || $end) {
                throw ValidationException::withMessages([
                    'party_code_start' => 'Party code ranges can only be set on a party control account.',
                ]);
            }

            return;
        }

        if (! $start || ! $end) {
            throw ValidationException::withMessages([
                'party_code_start' => 'Enter both the start and end codes for this party range.',
            ]);
        }

        if ($start > $end) {
            throw ValidationException::withMessages([
                'party_code_end' => 'The end code must be greater than or equal to the start code.',
            ]);
        }

        if ($chartAccount && $chartAccount->code >= $start && $chartAccount->code <= $end) {
            throw ValidationException::withMessages([
                'party_code_start' => 'The party control account code cannot be inside its own ledger range.',
            ]);
        }

        $overlapsAnotherRange = ChartAccount::query()
            ->whereNotNull('party_type')
            ->whereNotNull('party_code_start')
            ->whereNotNull('party_code_end')
            ->when($chartAccount, fn ($query) => $query->where('id', '!=', $chartAccount->id))
            ->whereRaw('party_code_start + 0 <= ?', [(int) $end])
            ->whereRaw('party_code_end + 0 >= ?', [(int) $start])
            ->exists();
        if ($overlapsAnotherRange) {
            throw ValidationException::withMessages([
                'party_code_start' => 'This party account range overlaps another configured party range.',
            ]);
        }

        $occupiedByOtherAccounts = ChartAccount::query()
            ->whereRaw('code + 0 BETWEEN ? AND ?', [(int) $start, (int) $end])
            ->when($chartAccount, fn ($query) => $query
                ->where('id', '!=', $chartAccount->id)
                ->where(fn ($accounts) => $accounts->whereNull('parent_id')->orWhere('parent_id', '!=', $chartAccount->id)))
            ->exists();
        if ($occupiedByOtherAccounts) {
            throw ValidationException::withMessages([
                'party_code_start' => 'The selected range contains an account that is not a subledger of this control account.',
            ]);
        }

        $existingLedgersOutsideRange = $chartAccount?->children()
            ->whereNotNull('party_id')
            ->pluck('code')
            ->contains(fn (string $code): bool => ((int) $code < (int) $start || (int) $code > (int) $end)
                && ! in_array(intdiv((int) $code, 1000) * 1000, $chartAccount->extra_code_blocks ?? [], true));
        if ($existingLedgersOutsideRange) {
            throw ValidationException::withMessages([
                'party_code_start' => 'Move existing party ledgers into the new range before saving this change.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validatePartnerAccount(array $data, ?ChartAccount $chartAccount): void
    {
        $isPartnerGroup = ($data['posting_role'] ?? null) === 'partner_current_accounts';
        $rangeStart = $data['subaccount_code_start'] ?? null;
        $rangeEnd = $data['subaccount_code_end'] ?? null;
        $sharePercentage = $data['profit_share_percentage'] ?? null;
        $fixedDistributionAmount = $data['fixed_distribution_amount'] ?? null;

        if ($isPartnerGroup) {
            if (! $rangeStart || ! $rangeEnd || $rangeStart > $rangeEnd) {
                throw ValidationException::withMessages([
                    'subaccount_code_start' => 'Enter a valid start and end code for partner current accounts.',
                ]);
            }

            if ($chartAccount && $chartAccount->code >= $rangeStart && $chartAccount->code <= $rangeEnd) {
                throw ValidationException::withMessages([
                    'subaccount_code_start' => 'The partner account group code cannot be inside its subaccount range.',
                ]);
            }

            $occupiedCodes = ChartAccount::query()
                ->whereRaw('code + 0 BETWEEN ? AND ?', [(int) $rangeStart, (int) $rangeEnd])
                ->when($chartAccount, fn ($query) => $query->where(fn ($accounts) => $accounts
                    ->whereNull('parent_id')
                    ->orWhere('parent_id', '!=', $chartAccount->id)))
                ->exists();
            if ($occupiedCodes) {
                throw ValidationException::withMessages([
                    'subaccount_code_start' => 'The partner range contains accounts outside this partner account group.',
                ]);
            }

            $childrenOutsideRange = $chartAccount?->children()
                ->pluck('code')
                ->contains(fn (string $code): bool => ((int) $code < (int) $rangeStart || (int) $code > (int) $rangeEnd)
                    && ! in_array(intdiv((int) $code, 1000) * 1000, $chartAccount->extra_code_blocks ?? [], true));
            if ($childrenOutsideRange) {
                throw ValidationException::withMessages([
                    'subaccount_code_start' => 'Move existing child accounts into the configured partner range before saving.',
                ]);
            }

            if ($sharePercentage !== null || $fixedDistributionAmount !== null) {
                throw ValidationException::withMessages([
                    'profit_share_percentage' => 'Only partner leaf accounts can have a distribution percentage or amount.',
                ]);
            }

            return;
        }

        if ($rangeStart || $rangeEnd) {
            throw ValidationException::withMessages([
                'subaccount_code_start' => 'Subaccount ranges can only be set on the partner current accounts parent.',
            ]);
        }

        if ($chartAccount?->posting_role === 'partner_current_accounts'
            && $chartAccount->children()->where(fn ($query) => $query
                ->whereNotNull('profit_share_percentage')
                ->orWhereNotNull('fixed_distribution_amount'))->exists()) {
            throw ValidationException::withMessages([
                'posting_role' => 'A partner account group cannot be changed while it contains partner accounts.',
            ]);
        }

        $parent = ! empty($data['parent_id'])
            ? ChartAccount::query()->find($data['parent_id'])
            : $chartAccount?->parent;
        if ($parent?->posting_role === 'partner_current_accounts') {
            if (! empty($data['posting_role'])) {
                throw ValidationException::withMessages([
                    'posting_role' => 'Partner current account leaves cannot use a system posting role.',
                ]);
            }
            if (! $parent->subaccount_code_start || ! $parent->subaccount_code_end
                || ! app(AccountCodeBlocks::class)->contains($parent, $data['code'])) {
                throw ValidationException::withMessages([
                    'code' => 'Partner current account codes must be within the configured partner range.',
                ]);
            }
            if (($sharePercentage === null) === ($fixedDistributionAmount === null)) {
                throw ValidationException::withMessages([
                    'profit_share_percentage' => 'Set either a profit-sharing percentage or a fixed distribution amount for each partner account.',
                ]);
            }
            if ($chartAccount?->children()->exists()) {
                throw ValidationException::withMessages([
                    'profit_share_percentage' => 'Partner current accounts must be leaf accounts.',
                ]);
            }

            return;
        }

        if ($sharePercentage !== null || $fixedDistributionAmount !== null) {
            throw ValidationException::withMessages([
                'profit_share_percentage' => 'Distribution percentages and amounts can only be set on partner current accounts.',
            ]);
        }
    }

    /**
     * A blank code means "number it for me": the next free number of the parent's
     * group, or the next free thousand for a new top-level group.
     */
    private function fillBlankCode(Request $request, AccountCodeBlocks $blocks, ?ChartAccount $chartAccount = null): void
    {
        if ($request->filled('code')) {
            return;
        }

        $parent = $request->filled('parent_id') ? ChartAccount::query()->find($request->integer('parent_id')) : null;
        if ($chartAccount && (int) $chartAccount->parent_id === (int) $parent?->id) {
            $request->merge(['code' => $chartAccount->code]);

            return;
        }

        $request->merge([
            'code' => $parent ? $blocks->takeNextCode($blocks->ownerOf($parent)) : (string) $blocks->nextBlock(),
        ]);
    }

    /**
     * Groups sit on a full thousand; every other account sits inside its group's numbers.
     *
     * @param  array<string, mixed>  $data
     */
    private function validateCodeBelongsToGroup(array $data, AccountCodeBlocks $blocks, ?ChartAccount $chartAccount = null): void
    {
        $code = $data['code'];
        $parentId = $data['parent_id'] ?? null;
        if ($chartAccount && $chartAccount->code === $code && (int) $chartAccount->parent_id === (int) $parentId) {
            return;
        }

        if ($parentId) {
            $owner = $blocks->ownerOf(ChartAccount::query()->findOrFail($parentId));
            if ($owner->party_type) {
                throw ValidationException::withMessages([
                    'parent_id' => $owner->party_type.' accounts are created from Add Party, not here.',
                ]);
            }
            if (! $blocks->contains($owner, $code)) {
                throw ValidationException::withMessages([
                    'code' => 'Accounts under '.$owner->code.' '.$owner->name.' use codes '.$blocks->describe($owner).'. Next free code: '.$blocks->peekNextCode($owner).'.',
                ]);
            }

            return;
        }

        $isTakenByAnotherGroup = ChartAccount::query()->whereNotNull('extra_code_blocks')->get()
            ->contains(fn (ChartAccount $group): bool => in_array((int) $code, $group->extra_code_blocks, true));
        if ((int) $code % 1000 !== 0 || $isTakenByAnotherGroup) {
            throw ValidationException::withMessages([
                'code' => 'A new group needs its own full thousand. Next free: '.$blocks->nextBlock().'.',
            ]);
        }
    }

    private function validateCodeNotReservedByPartyRange(string $code, AccountCodeBlocks $blocks, ?ChartAccount $chartAccount = null): void
    {
        $control = ChartAccount::query()->whereNotNull('party_type')->get()
            ->first(fn (ChartAccount $control): bool => $blocks->contains($control, $code));

        if (! $control) {
            return;
        }

        $belongsToControl = $chartAccount
            && $chartAccount->parent_id === $control->id
            && ($chartAccount->party_id || $chartAccount->is_system);
        if (! $belongsToControl) {
            throw ValidationException::withMessages([
                'code' => 'This code is reserved for '.$control->party_type.' party ledgers.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateCodeNotReservedByPartnerRange(string $code, array $data, AccountCodeBlocks $blocks, ?ChartAccount $chartAccount = null): void
    {
        $group = ChartAccount::query()->where('posting_role', 'partner_current_accounts')->first();
        if (! $group || $group->id === $chartAccount?->id || ! $blocks->contains($group, $code)) {
            return;
        }

        if ((int) ($data['parent_id'] ?? 0) !== $group->id) {
            throw ValidationException::withMessages([
                'code' => 'This code is reserved for partner current accounts.',
            ]);
        }
    }
}
