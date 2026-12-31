<?php

namespace App\Accounting;

use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\Party;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalPostingService
{
    public function __construct(
        private ChartAccountService $accounts,
        private YearEndProfitDistributionService $yearEndDistribution,
    ) {}

    public function sync(BusinessEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $this->yearEndDistribution->assertDateOpen($entry->entry_date);
            $journal = JournalEntry::query()->where('source_business_entry_id', $entry->id)->first();
            if (! $entry->posted && ! $entry->confirmed_at) {
                $journal?->delete();

                return;
            }

            // A posted D.O. waits on the Dashboard; its sale is booked only once confirmed.
            if (in_array($entry->page, ['sale-voucher', 'delivery-order'], true) && ! $entry->confirmed_at) {
                $journal?->delete();

                return;
            }

            if (in_array($entry->page, ['purchase-contract', 'sale-contract', 'purchase-order', 'sales-order'], true)) {
                $journal?->delete();

                return;
            }

            $lines = $this->linesFor($entry);
            $debit = round(array_sum(array_column($lines, 'debit')), 2);
            $credit = round(array_sum(array_column($lines, 'credit')), 2);
            if ($debit <= 0 || $debit !== $credit) {
                throw ValidationException::withMessages([
                    'amount' => 'The transaction cannot be posted because its journal is not balanced.',
                ]);
            }

            $journal = JournalEntry::query()->updateOrCreate(
                ['source_business_entry_id' => $entry->id],
                [
                    'source_party_id' => null,
                    'entry_date' => $entry->entry_date,
                    'reference' => $entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference,
                    'description' => $entry->description,
                    'posted_at' => now(),
                ],
            );
            $journal->lines()->delete();
            $journal->lines()->createMany($lines);
        });
    }

    private function linesFor(BusinessEntry $entry): array
    {
        $amount = round((float) $entry->amount, 2);
        if ($amount <= 0 && ! in_array($entry->page, ['sale-voucher', 'delivery-order', 'bags-sale'], true)) {
            throw ValidationException::withMessages(['amount' => 'Enter a positive amount before posting this transaction.']);
        }

        return match ($entry->page) {
            'cash-payment', 'cash-receipt' => $this->cashVoucherLines($entry, $amount),
            'cash-detail' => $this->cashDetailLines($entry, $amount),
            'capital-tracking' => $this->pair(
                $this->role('cash_in_hand'),
                $this->chosenAccount($entry) ?? $this->role('owner_capital'),
                $amount,
                $entry->description,
            ),
            'business-expenses' => $this->pair(
                $this->role('operating_expenses'),
                $this->role('cash_in_hand'),
                $amount,
                $entry->description,
            ),
            'drawings', 'home-expenses' => $this->pair(
                $this->role('home_expenses'),
                $this->role('cash_in_hand'),
                $amount,
                $entry->description,
            ),
            'purchase-voucher', 'bags-purchase' => $this->purchaseLines($entry, $amount),
            'sale-voucher', 'delivery-order', 'bags-sale' => $this->saleLines($entry, $amount),
            'journal-voucher' => $this->manualJournalLines($entry, $amount),
            default => throw ValidationException::withMessages([
                'page' => 'No automatic posting rule is configured for this transaction type.',
            ]),
        };
    }

    private function cashVoucherLines(BusinessEntry $entry, float $amount): array
    {
        $party = Party::query()->findOrFail($entry->party_id);
        $partyAccount = $this->accounts->activePartyAccount($party);
        $cashRole = match ($entry->payment_method) {
            'Bank' => 'cash_at_bank',
            'Cheque on Hand' => 'cheque_on_hand',
            'Cash' => 'cash_in_hand',
            default => throw ValidationException::withMessages([
                'payment_method' => 'Choose Cash, Bank or Cheque on Hand before posting this voucher.',
            ]),
        };
        $cashAccount = $this->role($cashRole);

        if ($entry->page === 'cash-receipt') {
            return $this->pair($cashAccount, $partyAccount, $amount, $entry->description);
        }

        return $this->pair($partyAccount, $cashAccount, $amount, $entry->description);
    }

    private function cashDetailLines(BusinessEntry $entry, float $amount): array
    {
        $type = strtolower(trim((string) $entry->entry_type));
        if ($type === 'deposit') {
            return $this->pair($this->role('cash_at_bank'), $this->role('cash_in_hand'), $amount, $entry->description);
        }
        if ($type === 'withdrawal') {
            return $this->pair($this->role('cash_in_hand'), $this->role('cash_at_bank'), $amount, $entry->description);
        }

        $party = $entry->party_id ? Party::query()->findOrFail($entry->party_id) : null;
        if (in_array($type, ['cash in', 'receipt'], true)) {
            return $this->pair(
                $this->role('cash_in_hand'),
                $party ? $this->accounts->activePartyAccount($party) : $this->role('other_income'),
                $amount,
                $entry->description,
            );
        }
        if (in_array($type, ['cash out', 'payment'], true)) {
            if ($party && ! $party->chart_account_id && ! in_array($party->type, ['Supplier', 'Broker'], true)) {
                throw ValidationException::withMessages([
                    'party_id' => 'Cash out entries must select a supplier or broker account.',
                ]);
            }

            return $this->pair(
                $party ? $this->accounts->activePartyAccount($party) : $this->role('operating_expenses'),
                $this->role('cash_in_hand'),
                $amount,
                $entry->description,
            );
        }
        $chosenAccount = $this->chosenAccount($entry);
        if ($type === 'income') {
            return $this->pair($this->role('cash_in_hand'), $chosenAccount ?? $this->role('other_income'), $amount, $entry->description);
        }
        if ($type === 'expense') {
            return $this->pair($chosenAccount ?? $this->role('operating_expenses'), $this->role('cash_in_hand'), $amount, $entry->description);
        }
        if ($type === 'home expense') {
            return $this->pair($chosenAccount ?? $this->role('home_expenses'), $this->role('cash_in_hand'), $amount, $entry->description);
        }
        if ($type === 'asset') {
            return $this->pair($chosenAccount ?? $this->role('inventory'), $this->role('cash_in_hand'), $amount, $entry->description);
        }
        if ($type === 'liability') {
            return $this->manualJournalLines($entry, $amount);
        }

        throw ValidationException::withMessages([
            'entry_type' => 'Choose a supported cash detail type or select debit and credit accounts for an Asset or Liability entry.',
        ]);
    }

    /**
     * The chart account picked in the party box (e.g. Rent), which then replaces the page's usual
     * account. Null when the box is empty or holds a buyer, supplier or broker.
     */
    private function chosenAccount(BusinessEntry $entry): ?ChartAccount
    {
        $party = $entry->party_id ? Party::query()->findOrFail($entry->party_id) : null;

        return $party?->chart_account_id ? $this->accounts->activePartyAccount($party) : null;
    }

    private function purchaseLines(BusinessEntry $entry, float $amount): array
    {
        $party = $entry->party_id ? Party::query()->findOrFail($entry->party_id) : null;
        $base = round($amount - (float) $entry->sales_tax, 2);
        if ($base < 0) {
            throw ValidationException::withMessages(['sales_tax' => 'Tax cannot exceed the purchase amount.']);
        }
        $payable = $party ? $this->accounts->activePartyAccount($party) : $this->role('unassigned_purchase_payable');
        $this->accounts->assertNotAutomaticSide($payable, ['inventory', 'input_tax']);
        if ($entry->isDirectDeal()) {
            // Invoice Sold To buys these bags from the supplier, so they never enter our stock.
            return $this->directDealLines($entry, $this->soldToAccount($entry), $payable, $amount);
        }

        $lines = [[
            'chart_account_id' => $this->role('inventory')->id,
            'description' => $entry->description,
            'debit' => $base,
            'credit' => 0,
        ]];
        if ((float) $entry->sales_tax > 0) {
            $lines[] = [
                'chart_account_id' => $this->role('input_tax')->id,
                'description' => 'Purchase tax',
                'debit' => round((float) $entry->sales_tax, 2),
                'credit' => 0,
            ];
        }
        $lines[] = [
            'chart_account_id' => $payable->id,
            'description' => $entry->description,
            'debit' => 0,
            'credit' => $amount,
        ];

        return $lines;
    }

    private function saleLines(BusinessEntry $entry, float $amount): array
    {
        if (! $entry->confirmed_at && $entry->page !== 'bags-sale') {
            throw ValidationException::withMessages(['confirmed_at' => 'Confirm the D.O. before posting the sale.']);
        }

        $party = Party::query()->findOrFail($entry->party_id);
        $tax = round((float) $entry->sales_tax, 2);
        if ($tax < 0 || $tax > $amount) {
            throw ValidationException::withMessages(['sales_tax' => 'Tax cannot exceed the sale amount.']);
        }

        if ($entry->isDirectDeal()) {
            // Invoice Sold To supplies these bags to the buyer, so they never leave our stock.
            $lines = $this->directDealLines($entry, $this->accounts->activePartyAccount($party), $this->soldToAccount($entry), $amount);
            if ($entry->lifted) {
                $this->appendBrokerageCommission($lines, $entry);
            }

            return $lines;
        }

        $lines = $this->pair(
            $this->accounts->activePartyAccount($party),
            $this->role('sales_revenue'),
            $amount,
            $entry->description,
        );
        if ($tax > 0) {
            // The buyer owes the full amount; only the part without tax is our sale.
            $lines[1]['credit'] = round($amount - $tax, 2);
            $lines[] = [
                'chart_account_id' => $this->role('output_tax')->id,
                'description' => 'Sales tax',
                'debit' => 0,
                'credit' => $tax,
            ];
        }

        if ($entry->lifted) {
            $this->appendCostOfGoodsSold($lines, $entry);
            $this->appendBrokerageCommission($lines, $entry);
        }

        return $lines;
    }

    private function soldToAccount(BusinessEntry $entry): ChartAccount
    {
        return $this->accounts->activePartyAccount(Party::query()->findOrFail($entry->sold_to_party_id));
    }

    /**
     * The party that takes the bags owes the full amount to the party that gives them.
     *
     * @return array<int, array{chart_account_id: int, description: string, debit: float, credit: float}>
     */
    private function directDealLines(BusinessEntry $entry, ChartAccount $buyer, ChartAccount $seller, float $amount): array
    {
        $lines = $this->pair($buyer, $seller, $amount, $entry->description);
        $soldToLine = $entry->page === 'purchase-voucher' ? 0 : 1;
        $lines[$soldToLine]['description'] = ($soldToLine === 0 ? 'Invoice bought: ' : 'Invoice sold: ').$entry->description;

        return $lines;
    }

    /**
     * Brokerage is owed once the D.O. work is complete, whether or not a stock cost could be
     * matched. The contract names the broker and rate; without a contract the voucher does.
     */
    private function appendBrokerageCommission(array &$lines, BusinessEntry $entry): void
    {
        $source = $entry->contract_number
            ? BusinessEntry::query()->where('page', 'sale-contract')->where('contract_number', $entry->contract_number)->first()
            : $entry;
        if (! $source?->broker_id || (float) $source->brokerage <= 0) {
            return;
        }

        $commission = round((float) $entry->quantity * (float) $source->brokerage, 2);
        if ($commission <= 0) {
            return;
        }

        $brokerAccount = $this->accounts->activePartyAccount(Party::query()->findOrFail($source->broker_id));
        $this->accounts->assertNotAutomaticSide($brokerAccount, ['brokerage_expense'], 'broker_id');
        $lines[] = [
            'chart_account_id' => $this->role('brokerage_expense')->id,
            'description' => 'Brokerage commission',
            'debit' => $commission,
            'credit' => 0,
        ];
        $lines[] = [
            'chart_account_id' => $brokerAccount->id,
            'description' => 'Brokerage commission payable',
            'debit' => 0,
            'credit' => $commission,
        ];
    }

    private function appendCostOfGoodsSold(array &$lines, BusinessEntry $entry): void
    {
        $inventoryAccount = $this->role('inventory');
        DB::table('chart_accounts')
            ->where('id', $inventoryAccount->id)
            ->lockForUpdate()
            ->first();

        $purchases = BusinessEntry::query()
            ->whereIn('page', ['purchase-voucher', 'bags-purchase'])
            ->ownTrade()
            ->where('posted', true)
            ->where('yarn_type', $entry->yarn_type)
            ->whereDate('entry_date', '<=', $entry->entry_date->toDateString())
            ->get(['quantity', 'amount', 'sales_tax']);
        $purchasedQuantity = round((float) $purchases->sum('quantity'), 3);
        if ($purchasedQuantity <= 0) {
            return;
        }

        $purchaseCost = round((float) $purchases->sum(fn (BusinessEntry $purchase): float => (float) $purchase->amount - (float) $purchase->sales_tax), 2);
        // Bags sold above the purchased stock cost the same average rate, so profit is not overstated.
        $quantity = (float) $entry->quantity;
        $cost = round($quantity * ($purchaseCost / $purchasedQuantity), 2);
        if ($cost <= 0) {
            return;
        }

        $lines[] = [
            'chart_account_id' => $this->role('cost_of_goods_sold')->id,
            'description' => 'Cost of goods sold',
            'debit' => $cost,
            'credit' => 0,
        ];
        $lines[] = [
            'chart_account_id' => $this->role('inventory')->id,
            'description' => 'Stock issued',
            'debit' => 0,
            'credit' => $cost,
        ];
    }

    private function manualJournalLines(BusinessEntry $entry, float $amount): array
    {
        if (! $entry->debit_account_id || ! $entry->credit_account_id || $entry->debit_account_id === $entry->credit_account_id) {
            throw ValidationException::withMessages(['debit_account_id' => 'Select two different active leaf accounts for this Journal Voucher.']);
        }

        $accounts = [
            ChartAccount::query()->findOrFail($entry->debit_account_id),
            ChartAccount::query()->findOrFail($entry->credit_account_id),
        ];
        foreach ($accounts as $account) {
            if ($account->party_type) {
                throw ValidationException::withMessages([
                    'debit_account_id' => 'Party control accounts cannot receive direct postings.',
                ]);
            }

            if (in_array($account->posting_role, [
                ...ChartAccount::SYSTEM_CONTROLLED_CLOSING_ROLES,
                'partner_current_accounts',
            ], true)) {
                throw ValidationException::withMessages([
                    'debit_account_id' => 'Year-end closing and partner account group roles cannot receive manual postings.',
                ]);
            }

            if ($account->party_id) {
                $party = Party::query()->findOrFail($account->party_id);
                if ($this->accounts->activePartyAccount($party)->id !== $account->id) {
                    throw ValidationException::withMessages([
                        'debit_account_id' => 'Only active party ledgers in their configured range can receive transactions.',
                    ]);
                }
            }
        }

        return $this->pair(
            $accounts[0],
            $accounts[1],
            $amount,
            $entry->description,
        );
    }

    private function role(string $role): ChartAccount
    {
        return $this->accounts->activePostingAccount($role);
    }

    /**
     * @return array<int, array{chart_account_id: int, description: string, debit: float, credit: float}>
     */
    private function pair(ChartAccount $debitAccount, ChartAccount $creditAccount, float $amount, string $description): array
    {
        if ($debitAccount->is($creditAccount)) {
            throw ValidationException::withMessages([
                'party_id' => "{$debitAccount->code} · {$debitAccount->name} is already the other side of this entry. Choose a different account.",
            ]);
        }

        foreach ([$debitAccount, $creditAccount] as $account) {
            $account->loadCount('children');
            if (! $account->is_active || $account->children_count > 0) {
                throw ValidationException::withMessages(['posting_role' => 'Only active leaf accounts can receive transactions.']);
            }
        }

        return [
            ['chart_account_id' => $debitAccount->id, 'description' => $description, 'debit' => $amount, 'credit' => 0],
            ['chart_account_id' => $creditAccount->id, 'description' => $description, 'debit' => 0, 'credit' => $amount],
        ];
    }
}
