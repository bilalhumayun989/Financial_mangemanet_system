<?php

namespace App\Accounting;

use App\Models\ChartAccount;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Account numbering: every group owns a thousand block (18000 holds 18001-18999).
 * When a group's numbers run out, it continues in the next thousand after the
 * whole chart. The extra blocks are remembered on the group itself, so all its
 * accounts stay under the same parent and total together.
 */
class AccountCodeBlocks
{
    private const LAST_BLOCK = 99000;

    /**
     * The group whose number blocks an account belongs to: the nearest party control
     * or partner group above it, otherwise its top-level account.
     */
    public function ownerOf(ChartAccount $account): ChartAccount
    {
        while (! $account->party_type && $account->posting_role !== 'partner_current_accounts' && $account->parent) {
            $account = $account->parent;
        }

        return $account;
    }

    /**
     * Every number range the group may use, in the order they fill up.
     *
     * @return list<array{0: int, 1: int}>
     */
    public function rangesOf(ChartAccount $owner): array
    {
        [$start, $end] = match (true) {
            $owner->party_type !== null => [(int) $owner->party_code_start, (int) $owner->party_code_end],
            $owner->posting_role === 'partner_current_accounts' => [(int) $owner->subaccount_code_start, (int) $owner->subaccount_code_end],
            default => [$this->blockOf($owner->code) + 1, $this->blockOf($owner->code) + 999],
        };
        $ranges = $start >= 1000 && $end >= $start ? [[$start, $end]] : [];
        foreach ($owner->extra_code_blocks ?? [] as $block) {
            $ranges[] = [(int) $block + 1, (int) $block + 999];
        }

        return $ranges;
    }

    public function contains(ChartAccount $owner, string $code): bool
    {
        foreach ($this->rangesOf($owner) as [$start, $end]) {
            if ((int) $code >= $start && (int) $code <= $end) {
                return true;
            }
        }

        return false;
    }

    public function describe(ChartAccount $owner): string
    {
        return implode(', ', array_map(fn (array $range): string => $range[0].'–'.$range[1], $this->rangesOf($owner)));
    }

    /**
     * @param  Collection<string, mixed>|null  $usedCodes  codes already taken, keyed by code
     * @return list<string>
     */
    public function freeCodes(ChartAccount $owner, ?Collection $usedCodes = null): array
    {
        $usedCodes ??= $this->usedCodes();
        $freeCodes = [];
        foreach ($this->rangesOf($owner) as [$start, $end]) {
            for ($code = $start; $code <= $end; $code++) {
                if (! $usedCodes->has((string) $code)) {
                    $freeCodes[] = (string) $code;
                }
            }
        }

        return $freeCodes;
    }

    /**
     * The next free number of a group, without opening a new block yet.
     *
     * @param  Collection<string, mixed>|null  $usedCodes
     */
    public function peekNextCode(ChartAccount $owner, ?Collection $usedCodes = null): string
    {
        return $this->freeCodes($owner, $usedCodes)[0]
            ?? (string) (($this->upcomingPartyBlocks()[$owner->id] ?? $this->nextBlock()) + 1);
    }

    /**
     * The next free number of a group. Opens a new thousand block when the group is full.
     */
    public function takeNextCode(ChartAccount $owner): string
    {
        $code = $this->peekNextCode($owner);
        $this->openBlockFor($owner, $code);

        return $code;
    }

    /**
     * Give a full group the new block that holds this code.
     */
    public function openBlockFor(ChartAccount $owner, string $code): void
    {
        if ($this->contains($owner, $code)) {
            return;
        }

        $owner->update(['extra_code_blocks' => [...($owner->extra_code_blocks ?? []), $this->blockOf($code)]]);
    }

    /**
     * The first thousand after every number the chart already uses or reserves.
     */
    public function nextBlock(): int
    {
        $last = ChartAccount::query()
            ->get(['id', 'code', 'party_code_end', 'subaccount_code_end', 'extra_code_blocks'])
            ->max(fn (ChartAccount $account): int => max(
                (int) $account->code,
                (int) $account->party_code_end,
                (int) $account->subaccount_code_end,
                ...array_map('intval', $account->extra_code_blocks ?? []),
            ));
        $next = $this->blockOf((string) $last) + 1000;
        if ($next > self::LAST_BLOCK) {
            throw ValidationException::withMessages([
                'code' => 'No account numbers are left: the chart already reaches 99999.',
            ]);
        }

        return $next;
    }

    /**
     * Full party groups and the new block each one continues in. Two groups that are
     * full at the same time get different blocks, so a code always means one party type.
     *
     * @return array<int, int> control account id => block start
     */
    public function upcomingPartyBlocks(): array
    {
        $usedCodes = $this->usedCodes();
        $fullControls = ChartAccount::query()
            ->whereNotNull('party_type')
            ->where('is_active', true)
            ->orderByCode()
            ->get()
            ->filter(fn (ChartAccount $control): bool => $this->rangesOf($control) !== []
                && $this->freeCodes($control, $usedCodes) === []);
        if ($fullControls->isEmpty()) {
            return [];
        }

        $block = $this->nextBlock();
        $blocks = [];
        foreach ($fullControls as $control) {
            $blocks[$control->id] = $block;
            $block += 1000;
        }

        return $blocks;
    }

    public function blockOf(string $code): int
    {
        return intdiv((int) $code, 1000) * 1000;
    }

    /**
     * @return Collection<string, int>
     */
    public function usedCodes(): Collection
    {
        return ChartAccount::query()->pluck('id', 'code');
    }
}
