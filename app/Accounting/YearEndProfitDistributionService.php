<?php

namespace App\Accounting;

use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\YearEndClose;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YearEndProfitDistributionService
{
    /**
     * Categories that are closed to the Trading and P&L accounts at year end.
     */
    private const OPEN_TRANSACTIONS_MESSAGE = 'Post or remove all unposted transactions, and confirm posted D.O.s on the Dashboard, in this period before closing it.';

    private const RESULT_CATEGORIES = ['revenue', 'cost_of_goods_sold', 'other_income', 'operating_expenses', 'other_expenses'];

    public function preview(DateTimeInterface $from, DateTimeInterface $to): array
    {
        return $this->calculate($from, $to);
    }

    public function close(DateTimeInterface $from, DateTimeInterface $to): YearEndClose
    {
        $fromDate = $from->format('Y-m-d');
        $toDate = $to->format('Y-m-d');
        if ($fromDate > $toDate) {
            throw ValidationException::withMessages([
                'from' => 'The start date must be on or before the end date.',
            ]);
        }

        return DB::transaction(function () use ($fromDate, $toDate): YearEndClose {
            $this->lockPeriodPostingAccount();

            if (YearEndClose::query()
                ->where('status', 'closed')
                ->whereDate('from_date', '<=', $toDate)
                ->whereDate('to_date', '>=', $fromDate)
                ->exists()) {
                throw ValidationException::withMessages([
                    'to' => 'This period overlaps a period that is already closed.',
                ]);
            }

            if ($this->hasOpenTransactions($fromDate, $toDate)) {
                throw ValidationException::withMessages([
                    'period' => self::OPEN_TRANSACTIONS_MESSAGE,
                ]);
            }

            $summary = $this->calculate($fromDate, $toDate);
            if ($summary['warnings']) {
                throw ValidationException::withMessages([
                    'period' => implode(' ', $summary['warnings']),
                ]);
            }

            $close = YearEndClose::query()->create([
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => auth()->id(),
                'summary' => [
                    'results' => $summary['summary'],
                    'statements' => $summary['statements'],
                ],
            ]);

            $journal = JournalEntry::query()->create([
                'entry_date' => $toDate,
                'reference' => 'YE-CLOSE-'.$close->id,
                'description' => 'Year-end profit distribution '.$fromDate.' to '.$toDate,
                'posted_at' => now(),
            ]);
            $journal->lines()->createMany($summary['closing_lines']);
            $close->update(['close_journal_entry_id' => $journal->id]);

            return $close->fresh();
        });
    }

    public function reopen(YearEndClose $close, string $reason): YearEndClose
    {
        return DB::transaction(function () use ($close, $reason): YearEndClose {
            $this->lockPeriodPostingAccount();
            $lockedClose = YearEndClose::query()->lockForUpdate()->findOrFail($close->id);
            if ($lockedClose->status !== 'closed' || ! $lockedClose->close_journal_entry_id) {
                throw ValidationException::withMessages([
                    'period' => 'Only a closed period with a closing journal can be reopened.',
                ]);
            }

            $originalLines = JournalLine::query()
                ->where('journal_entry_id', $lockedClose->close_journal_entry_id)
                ->get();
            $reversal = JournalEntry::query()->create([
                'entry_date' => $lockedClose->to_date,
                'reference' => 'YE-REOPEN-'.$lockedClose->id,
                'description' => 'Reversal of year-end close '.$lockedClose->id,
                'posted_at' => now(),
            ]);
            $reversal->lines()->createMany($originalLines->map(fn (JournalLine $line): array => [
                'chart_account_id' => $line->chart_account_id,
                'description' => 'Reversal · '.($line->description ?? 'Year-end closing entry'),
                'debit' => $line->credit,
                'credit' => $line->debit,
            ])->all());

            $lockedClose->update([
                'status' => 'reopened',
                'reversal_journal_entry_id' => $reversal->id,
                'reopened_at' => now(),
                'reopened_by' => auth()->id(),
                'reopen_reason' => $reason,
            ]);

            return $lockedClose->fresh();
        });
    }

    public function assertDateOpen(DateTimeInterface|string $date): void
    {
        $this->lockPeriodPostingAccount();
        $dateValue = $date instanceof DateTimeInterface ? $date->format('Y-m-d') : $date;
        $close = YearEndClose::query()
            ->where('status', 'closed')
            ->whereDate('from_date', '<=', $dateValue)
            ->whereDate('to_date', '>=', $dateValue)
            ->first();

        if ($close) {
            throw ValidationException::withMessages([
                'entry_date' => 'This date is in a closed period. Reopen the period with an audit reason before changing transactions.',
            ]);
        }
    }

    private function calculate(DateTimeInterface|string $from, DateTimeInterface|string $to): array
    {
        $fromDate = $from instanceof DateTimeInterface ? $from->format('Y-m-d') : $from;
        $toDate = $to instanceof DateTimeInterface ? $to->format('Y-m-d') : $to;
        $accounts = ChartAccount::query()->withCount('children')->orderByCode()->get()->keyBy('id');
        $periodBalances = $this->journalBalances($fromDate, $toDate)->keyBy('chart_account_id');
        $warnings = [];
        if ($this->hasOpenTransactions($fromDate, $toDate)) {
            $warnings[] = self::OPEN_TRANSACTIONS_MESSAGE;
        }

        $trading = $this->requiredRole('trading_account');
        $profitLoss = $this->requiredRole('profit_loss_account');
        $distribution = $this->requiredRole('partners_distribution');
        $homeExpensesAccount = $this->requiredRole('home_expenses');
        $retainedEarnings = $this->requiredRole('retained_earnings');
        $homeExpenseAccounts = $this->homeExpenseAccounts($accounts, $homeExpensesAccount);
        $partnerGroup = ChartAccount::query()
            ->where('posting_role', 'partner_current_accounts')
            ->where('is_active', true)
            ->first();

        $partners = $partnerGroup
            ? $accounts->where('parent_id', $partnerGroup->id)
                ->filter(fn (ChartAccount $account): bool => $account->is_active && $account->children_count === 0)
                ->values()
            : collect();
        if (! $partnerGroup || ! $partnerGroup->subaccount_code_start || ! $partnerGroup->subaccount_code_end) {
            $warnings[] = 'Configure an active Partner Current Accounts parent and its code range in Chart of Accounts.';
        }
        if ($partners->isEmpty()) {
            $warnings[] = 'Add at least one active partner leaf account with a profit-sharing percentage.';
        }
        if ($partnerGroup && $partnerGroup->subaccount_code_start && $partnerGroup->subaccount_code_end) {
            foreach ($partners as $partner) {
                if (! app(AccountCodeBlocks::class)->contains($partnerGroup, $partner->code)) {
                    $warnings[] = 'Move partner account '.$partner->code.' into the configured partner code range before closing.';
                }
            }
        }

        $percentagePartners = $partners->filter(fn (ChartAccount $partner): bool => $partner->profit_share_percentage !== null);
        $fixedAmountPartners = $partners->filter(fn (ChartAccount $partner): bool => $partner->fixed_distribution_amount !== null);
        $shareTotal = (int) $percentagePartners->sum(fn (ChartAccount $partner): int => (int) round((float) $partner->profit_share_percentage * 100));
        if ($shareTotal > 10000) {
            $warnings[] = 'Partner profit-sharing percentages cannot total more than 100%. Current total: '.number_format($shareTotal / 100, 2).'%.';
        }
        $companyOwnerShare = round(max(0, 10000 - $shareTotal) / 100, 2);
        foreach ($partners as $partner) {
            if (($partner->profit_share_percentage === null) === ($partner->fixed_distribution_amount === null)) {
                $warnings[] = 'Set either a percentage or a fixed distribution amount for '.$partner->name.'.';
            }
        }

        $categoryNets = [];
        $categoryRows = [];
        foreach (['revenue', 'cost_of_goods_sold', 'other_income', 'operating_expenses', 'other_expenses'] as $category) {
            $categoryRows[$category] = [];
            $categoryNets[$category] = 0.0;
            foreach ($accounts->where('category', $category)->where('children_count', 0) as $account) {
                $balance = $periodBalances->get($account->id);
                $netDebit = round((float) ($balance?->debit_total ?? 0) - (float) ($balance?->credit_total ?? 0), 2);
                if ($netDebit === 0.0) {
                    continue;
                }
                if (! $account->is_active) {
                    $warnings[] = 'Reactivate '.$account->code.' '.$account->name.' before closing; it has period activity.';
                }

                $categoryNets[$category] += $netDebit;
                $categoryRows[$category][] = [
                    'account' => $account,
                    'amount' => abs($netDebit),
                    'normal' => $netDebit > 0 ? 'Dr' : 'Cr',
                ];
            }
            $categoryNets[$category] = round($categoryNets[$category], 2);
        }

        $homeNetDebit = 0.0;
        $homeExpenseRows = [];
        foreach ($homeExpenseAccounts as $homeExpenseAccount) {
            $homeBalance = $periodBalances->get($homeExpenseAccount->id);
            $netDebit = round((float) ($homeBalance?->debit_total ?? 0) - (float) ($homeBalance?->credit_total ?? 0), 2);
            if ($netDebit === 0.0 && ! $homeExpenseAccount->posting_role) {
                continue;
            }
            $homeNetDebit = round($homeNetDebit + $netDebit, 2);
            if ($netDebit !== 0.0 && ! $homeExpenseAccount->is_active) {
                $warnings[] = 'Reactivate the Home Expenses account '.$homeExpenseAccount->code.' before closing; it has period activity.';
            }
            $homeExpenseRows[] = [
                'account' => $homeExpenseAccount,
                'amount' => abs($netDebit),
                'normal' => $netDebit > 0 ? 'Dr' : ($netDebit < 0 ? 'Cr' : '—'),
            ];
        }

        $grossNetDebit = round($categoryNets['revenue'] + $categoryNets['cost_of_goods_sold'], 2);
        $businessNetDebit = round(
            $grossNetDebit + $categoryNets['other_income'] + $categoryNets['operating_expenses'] + $categoryNets['other_expenses'],
            2,
        );
        $distributableNetDebit = round($businessNetDebit + $homeNetDebit, 2);
        $shareAllocations = [];
        $remainingResult = abs($distributableNetDebit);
        foreach ($fixedAmountPartners as $partner) {
            $share = min(round((float) $partner->fixed_distribution_amount, 2), $remainingResult);
            if ($share < (float) $partner->fixed_distribution_amount) {
                $warnings[] = 'Fixed distribution for '.$partner->name.' exceeds the available period result.';
            }
            $remainingResult = round($remainingResult - $share, 2);
            $shareAllocations[] = [
                'account' => $partner,
                'percentage' => null,
                'share_label' => 'Fixed amount',
                'signed_amount' => $distributableNetDebit >= 0 ? $share : -$share,
                'amount' => $share,
            ];
        }
        $percentageBase = $remainingResult;
        foreach ($percentagePartners as $partner) {
            $share = min(
                round($percentageBase * (float) $partner->profit_share_percentage / 100, 2),
                $remainingResult,
            );
            $allocation = $distributableNetDebit >= 0 ? $share : -$share;
            $remainingResult = round($remainingResult - $share, 2);
            $shareAllocations[] = [
                'account' => $partner,
                'percentage' => (float) $partner->profit_share_percentage,
                'share_label' => number_format((float) $partner->profit_share_percentage, 2).'% of result',
                'signed_amount' => $allocation,
                'amount' => $share,
            ];
        }
        $partnerAllocationTotal = round(array_sum(array_column($shareAllocations, 'amount')), 2);
        $companyOwnerNetDebit = $distributableNetDebit >= 0
            ? round(abs($distributableNetDebit) - $partnerAllocationTotal, 2)
            : -round(abs($distributableNetDebit) - $partnerAllocationTotal, 2);

        $closingLines = [];
        foreach ($categoryRows['revenue'] as $row) {
            $account = $row['account'];
            $netDebit = $this->netDebit($periodBalances->get($account->id));
            $this->appendTransfer($closingLines, $account, $trading, $netDebit, 'Close revenue to Trading A/C');
        }
        foreach ($categoryRows['cost_of_goods_sold'] as $row) {
            $account = $row['account'];
            $this->appendTransfer($closingLines, $account, $trading, $this->netDebit($periodBalances->get($account->id)), 'Close cost of goods sold to Trading A/C');
        }
        $this->appendTransfer($closingLines, $trading, $profitLoss, $grossNetDebit, 'Transfer gross result to Profit & Loss A/C');

        foreach (['other_income', 'operating_expenses', 'other_expenses'] as $category) {
            foreach ($categoryRows[$category] as $row) {
                $account = $row['account'];
                $this->appendTransfer($closingLines, $account, $profitLoss, $this->netDebit($periodBalances->get($account->id)), 'Close '.$account->name.' to Profit & Loss A/C');
            }
        }
        foreach ($homeExpenseRows as $row) {
            $this->appendTransfer(
                $closingLines,
                $row['account'],
                $profitLoss,
                $this->netDebit($periodBalances->get($row['account']->id)),
                'Deduct Home Expenses from Profit & Loss A/C',
            );
        }
        $this->appendTransfer($closingLines, $profitLoss, $distribution, $distributableNetDebit, 'Transfer distributable result to Partners Distribution');

        if ($distributableNetDebit !== 0.0) {
            $closingLines[] = [
                'chart_account_id' => $distribution->id,
                'description' => $distributableNetDebit > 0 ? 'Clear distribution account for shared loss' : 'Clear distribution account for shared profit',
                'debit' => $distributableNetDebit < 0 ? abs($distributableNetDebit) : 0,
                'credit' => $distributableNetDebit > 0 ? $distributableNetDebit : 0,
            ];
            foreach ($shareAllocations as $allocation) {
                $partner = $allocation['account'];
                $amount = $allocation['signed_amount'];
                if ($amount !== 0.0) {
                    $closingLines[] = [
                        'chart_account_id' => $partner->id,
                        'description' => ($distributableNetDebit > 0 ? 'Partner loss share · ' : 'Partner profit share · ').$allocation['share_label'],
                        'debit' => max(0, $amount),
                        'credit' => max(0, -$amount),
                    ];
                }
            }
            if ($companyOwnerNetDebit !== 0.0) {
                $closingLines[] = [
                    'chart_account_id' => $retainedEarnings->id,
                    'description' => 'Company/Owner share to retained earnings',
                    'debit' => max(0, $companyOwnerNetDebit),
                    'credit' => max(0, -$companyOwnerNetDebit),
                ];
            }
        }

        $debits = round(array_sum(array_column($closingLines, 'debit')), 2);
        $credits = round(array_sum(array_column($closingLines, 'credit')), 2);
        if ($debits !== $credits) {
            throw ValidationException::withMessages([
                'period' => 'The calculated closing journal is not balanced. No close was posted.',
            ]);
        }

        $asOfBalances = $this->journalBalances(null, $toDate)->keyBy('chart_account_id');
        foreach ($closingLines as $line) {
            $balance = $asOfBalances->get($line['chart_account_id']);
            if (! $balance) {
                $balance = new JournalLine([
                    'chart_account_id' => $line['chart_account_id'],
                    'debit_total' => 0,
                    'credit_total' => 0,
                ]);
                $asOfBalances->put($line['chart_account_id'], $balance);
            }
            $balance->setAttribute('debit_total', (float) $balance->debit_total + $line['debit']);
            $balance->setAttribute('credit_total', (float) $balance->credit_total + $line['credit']);
        }
        $balanceSheetRows = [];
        $balanceSheetTotals = [
            'assets' => 0.0,
            'liabilities' => 0.0,
            'equity' => 0.0,
        ];
        $unclosedResultNetDebit = 0.0;
        foreach ($accounts->where('children_count', 0) as $account) {
            $balance = $asOfBalances->get($account->id);
            $netDebit = round((float) ($balance?->debit_total ?? 0) - (float) ($balance?->credit_total ?? 0), 2);
            if ($netDebit === 0.0) {
                continue;
            }
            if (in_array($account->category, self::RESULT_CATEGORIES, true)) {
                $unclosedResultNetDebit += $netDebit;

                continue;
            }

            $balanceSheetRows[] = [
                'code' => $account->code,
                'name' => $account->name,
                'category' => $account->category,
                'amount' => abs($netDebit),
                'normal' => $netDebit > 0 ? 'Dr' : 'Cr',
            ];
            if ($account->category === 'assets') {
                $balanceSheetTotals['assets'] += $netDebit;
            } elseif (in_array($account->category, ['liabilities', 'taxes_statutory'], true)) {
                $balanceSheetTotals['liabilities'] -= $netDebit;
            } elseif ($account->category === 'equity') {
                $balanceSheetTotals['equity'] -= $netDebit;
            }
        }
        $unclosedResultNetDebit = round($unclosedResultNetDebit, 2);
        if ($unclosedResultNetDebit !== 0.0) {
            $balanceSheetRows[] = [
                'code' => '—',
                'name' => 'Unclosed profit / loss from earlier periods',
                'category' => 'equity',
                'amount' => abs($unclosedResultNetDebit),
                'normal' => $unclosedResultNetDebit > 0 ? 'Dr' : 'Cr',
            ];
            $balanceSheetTotals['equity'] -= $unclosedResultNetDebit;
        }
        $balanceSheetTotals = array_map(fn (float $amount): float => round($amount, 2), $balanceSheetTotals);

        return [
            'warnings' => array_values(array_unique($warnings)),
            'closing_lines' => $closingLines,
            'summary' => [
                'gross_profit' => round(-$grossNetDebit, 2),
                'other_income' => round(-$categoryNets['other_income'], 2),
                'business_expenses' => round($categoryNets['operating_expenses'], 2),
                'other_expenses' => round($categoryNets['other_expenses'], 2),
                'net_business_profit' => round(-$businessNetDebit, 2),
                'home_expenses' => round($homeNetDebit, 2),
                'distributable_result' => round(-$distributableNetDebit, 2),
                'result_label' => $distributableNetDebit > 0 ? 'LOSS' : ($distributableNetDebit < 0 ? 'PROFIT' : 'NO PROFIT / LOSS'),
                'retained_earnings' => round(-$companyOwnerNetDebit, 2),
                'company_owner' => [
                    'account_id' => $retainedEarnings->id,
                    'code' => $retainedEarnings->code,
                    'name' => $retainedEarnings->name,
                    'percentage' => $companyOwnerShare,
                    'amount' => abs($companyOwnerNetDebit),
                    'result' => $companyOwnerNetDebit > 0 ? 'LOSS' : ($companyOwnerNetDebit < 0 ? 'PROFIT' : 'NO PROFIT / LOSS'),
                ],
                'partners' => array_map(fn (array $allocation): array => [
                    'account_id' => $allocation['account']->id,
                    'code' => $allocation['account']->code,
                    'name' => $allocation['account']->name,
                    'percentage' => $allocation['percentage'],
                    'share_label' => $allocation['share_label'],
                    'amount' => $allocation['amount'],
                    'result' => $distributableNetDebit > 0 ? 'LOSS' : ($distributableNetDebit < 0 ? 'PROFIT' : 'NO PROFIT / LOSS'),
                ], $shareAllocations),
            ],
            'statements' => [
                'trading' => [
                    'revenue' => $this->rowsFor($categoryRows['revenue']),
                    'cost_of_goods_sold' => $this->rowsFor($categoryRows['cost_of_goods_sold']),
                ],
                'profit_loss' => [
                    'other_income' => $this->rowsFor($categoryRows['other_income']),
                    'business_expenses' => $this->rowsFor($categoryRows['operating_expenses']),
                    'other_expenses' => $this->rowsFor($categoryRows['other_expenses']),
                ],
                'home_expense' => [
                    'rows' => array_map(fn (array $row): array => [
                        'code' => $row['account']->code,
                        'name' => $row['account']->name,
                        'amount' => $row['amount'],
                        'normal' => $row['normal'],
                    ], $homeExpenseRows),
                ],
                'balance_sheet' => $balanceSheetRows,
                'balance_sheet_totals' => [
                    ...$balanceSheetTotals,
                    'liabilities_and_equity' => round($balanceSheetTotals['liabilities'] + $balanceSheetTotals['equity'], 2),
                ],
            ],
        ];
    }

    /**
     * Every account that holds spending: business expenses (operating, brokerage, other) and home expenses.
     *
     * @return Collection<int, ChartAccount>
     */
    public function expenseAccounts(): Collection
    {
        $accounts = ChartAccount::query()->with(['parent', 'party'])->withCount('children')->orderByCode()->get()->keyBy('id');
        $homeExpensesAccount = $accounts->firstWhere('posting_role', 'home_expenses');

        return $accounts
            ->filter(fn (ChartAccount $account): bool => $account->children_count === 0
                && in_array($account->category, ['operating_expenses', 'other_expenses'], true))
            ->concat($homeExpensesAccount ? $this->homeExpenseAccounts($accounts, $homeExpensesAccount) : [])
            ->sortBy(fn (ChartAccount $account): int => (int) $account->code)
            ->values();
    }

    /**
     * Home expense leaves: the role accounts plus any leaf added under the
     * dedicated Home Expense group (for example 13002 Home Electricity).
     *
     * @param  Collection<int, ChartAccount>  $accounts
     * @return Collection<int, ChartAccount>
     */
    private function homeExpenseAccounts(Collection $accounts, ChartAccount $homeExpensesAccount): Collection
    {
        $groupId = $homeExpensesAccount->parent_id;
        $group = $groupId ? $accounts->get($groupId) : null;
        $isDedicatedGroup = $group
            && ! $group->posting_role
            && ! $group->party_type
            && $accounts->where('parent_id', $group->id)
                ->every(fn (ChartAccount $child): bool => in_array($child->posting_role, [null, 'home_expenses'], true) && ! $child->party_type);

        return $accounts
            ->filter(function (ChartAccount $account) use ($accounts, $group, $isDedicatedGroup): bool {
                if ($account->children_count > 0) {
                    return false;
                }
                if (in_array($account->posting_role, ['home_expenses', 'drawings'], true)) {
                    return true;
                }
                if (! $isDedicatedGroup || $account->category !== 'equity' || $account->posting_role) {
                    return false;
                }

                $parent = $accounts->get($account->parent_id);
                while ($parent) {
                    if ($parent->id === $group->id) {
                        return true;
                    }
                    $parent = $accounts->get($parent->parent_id);
                }

                return false;
            })
            ->values();
    }

    /**
     * Unposted transactions, and posted D.O.s still waiting for Dashboard confirmation,
     * are not in the books yet, so the period cannot be closed over them.
     */
    private function hasOpenTransactions(string $fromDate, string $toDate): bool
    {
        return BusinessEntry::query()
            ->whereDate('entry_date', '>=', $fromDate)
            ->whereDate('entry_date', '<=', $toDate)
            ->whereNotIn('page', ['purchase-contract', 'sale-contract', 'purchase-order', 'sales-order'])
            ->where(fn ($query) => $query->where('posted', false)
                ->orWhere(fn ($sale) => $sale->whereIn('page', ['sale-voucher', 'delivery-order'])->whereNull('confirmed_at')))
            ->exists();
    }

    private function lockPeriodPostingAccount(): void
    {
        ChartAccount::query()
            ->where('posting_role', 'profit_loss_account')
            ->lockForUpdate()
            ->first();
    }

    private function requiredRole(string $role): ChartAccount
    {
        $account = ChartAccount::query()
            ->where('posting_role', $role)
            ->where('is_active', true)
            ->withCount('children')
            ->first();
        if (! $account || $account->party_type || $account->children_count > 0) {
            throw ValidationException::withMessages([
                'period' => 'Configure an active leaf account for the '.$role.' role before closing a period.',
            ]);
        }

        return $account;
    }

    private function journalBalances(?string $from, string $to): Collection
    {
        return JournalLine::query()
            ->select('chart_account_id')
            ->selectRaw('SUM(debit) as debit_total')
            ->selectRaw('SUM(credit) as credit_total')
            ->whereHas('journalEntry', function ($query) use ($from, $to): void {
                if ($from !== null) {
                    $query->whereDate('entry_date', '>=', $from);
                }
                $query->whereDate('entry_date', '<=', $to);
            })
            ->groupBy('chart_account_id')
            ->get();
    }

    private function netDebit(?JournalLine $balance): float
    {
        return round((float) ($balance?->debit_total ?? 0) - (float) ($balance?->credit_total ?? 0), 2);
    }

    private function appendTransfer(array &$lines, ChartAccount $source, ChartAccount $target, float $sourceNetDebit, string $description): void
    {
        if ($sourceNetDebit === 0.0) {
            return;
        }
        if (! $source->is_active || ! $target->is_active) {
            throw ValidationException::withMessages([
                'period' => 'Only active leaf accounts can receive closing entries.',
            ]);
        }

        $lines[] = [
            'chart_account_id' => $source->id,
            'description' => $description,
            'debit' => max(0, -$sourceNetDebit),
            'credit' => max(0, $sourceNetDebit),
        ];
        $lines[] = [
            'chart_account_id' => $target->id,
            'description' => $description,
            'debit' => max(0, $sourceNetDebit),
            'credit' => max(0, -$sourceNetDebit),
        ];
    }

    private function rowsFor(array $rows): array
    {
        return array_map(fn (array $row): array => [
            'code' => $row['account']->code,
            'name' => $row['account']->name,
            'amount' => $row['amount'],
            'normal' => $row['normal'],
        ], $rows);
    }
}
