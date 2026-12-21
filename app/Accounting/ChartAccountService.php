<?php

namespace App\Accounting;

use App\Models\ChartAccount;
use App\Models\Party;
use Illuminate\Validation\ValidationException;

class ChartAccountService
{
    public function ensurePartyAccount(Party $party, ?string $preferredCode = null): ChartAccount
    {
        if (! isset(ChartAccount::PARTY_TYPES[$party->type])) {
            throw ValidationException::withMessages(['type' => 'This contact type cannot receive an account code.']);
        }

        $account = ChartAccount::query()->where('party_id', $party->id)->first();
        $parent = ChartAccount::query()->where('party_type', $party->type)->lockForUpdate()->first();
        if (! $parent) {
            throw ValidationException::withMessages([
                'type' => 'Configure a party control account for '.$party->type.' contacts before creating a contact.',
            ]);
        }

        if ($account) {
            if ($account->parent_id !== $parent->id) {
                if ($account->journalLines()->exists()) {
                    throw ValidationException::withMessages(['type' => 'A contact with posted journal activity cannot change account category.']);
                }

                $account->update([
                    'code' => $this->nextCode($parent, $account->id),
                    'category' => $parent->category,
                    'normal_balance' => $parent->normal_balance,
                    'parent_id' => $parent->id,
                ]);
            }
            $account->update(['name' => $party->name]);
            $party->updateQuietly(['account_code' => $account->code]);

            return $account->fresh();
        }

        $account = ChartAccount::query()->create([
            'code' => $this->nextCode($parent, preferredCode: $preferredCode),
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
    }

    private function nextCode(ChartAccount $parent, ?int $excludeAccountId = null, ?string $preferredCode = null): string
    {
        $start = (int) $parent->code + 1;
        $end = intdiv((int) $parent->code, 100) * 100 + 99;
        $preferredNumber = $preferredCode === null ? null : (int) $preferredCode;
        $candidate = $preferredNumber !== null && $preferredNumber >= $start && $preferredNumber <= $end
            ? $preferredNumber
            : $start;
        $usedCodes = ChartAccount::query()
            ->whereBetween('code', [(string) $start, (string) $end])
            ->when($excludeAccountId, fn ($query) => $query->where('id', '!=', $excludeAccountId))
            ->lockForUpdate()
            ->pluck('code')
            ->map(fn (string $code): int => (int) $code)
            ->flip();

        for ($code = $candidate; $code <= $end; $code++) {
            if (! $usedCodes->has($code)) {
                return (string) $code;
            }
        }

        for ($code = $start; $code < $candidate; $code++) {
            if (! $usedCodes->has($code)) {
                return (string) $code;
            }
        }

        throw ValidationException::withMessages(['account_code' => 'This four-digit party account range is full. Add capacity to the chart before creating this contact.']);
    }

    public function activePostingAccount(string $role): ChartAccount
    {
        $account = ChartAccount::query()
            ->where('posting_role', $role)
            ->where('is_active', true)
            ->withCount('children')
            ->first();

        if (! $account || $account->children_count > 0) {
            throw ValidationException::withMessages([
                'posting_role' => 'Configure an active leaf account for the '.$role.' posting role before posting this transaction.',
            ]);
        }

        return $account;
    }

    public function activePartyAccount(Party $party): ChartAccount
    {
        $account = $this->ensurePartyAccount($party)->loadCount('children');

        if (! $account->is_active || $account->children_count > 0) {
            throw ValidationException::withMessages([
                'party_id' => 'The selected party account is inactive or is not a posting-level account.',
            ]);
        }

        return $account;
    }
}
