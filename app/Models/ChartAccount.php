<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChartAccount extends Model
{
    public const CATEGORIES = [
        'assets' => 'Assets',
        'liabilities' => 'Liabilities',
        'equity' => 'Equity',
        'revenue' => 'Revenue',
        'cost_of_goods_sold' => 'Cost of Goods Sold',
        'operating_expenses' => 'Operating Expenses',
        'other_income' => 'Other Income',
        'other_expenses' => 'Other Expenses',
        'taxes_statutory' => 'Taxes and Statutory Accounts',
    ];

    public const CATEGORY_RANGES = [
        'equity' => '1000-1999, 15000-16999',
        'liabilities' => '2000-2999, 5000-8999, 26000-26999',
        'assets' => '3000-3999, 9000-13999, 22000-23999',
        'cost_of_goods_sold' => '14000-14999',
        'operating_expenses' => '4000-4999, 24000-24999',
        'revenue' => '17000-21999',
        'taxes_statutory' => '25000-25999',
        'other_income' => '27000-27999',
        'other_expenses' => '',
    ];

    public const POSTING_ROLES = [
        'cash_in_hand' => 'Cash in Hand',
        'cash_at_bank' => 'Cash at Bank',
        'cheque_on_hand' => 'Cheques on Hand',
        'inventory' => 'Inventory',
        'input_tax' => 'Tax Receivables',
        'output_tax' => 'Sales Tax Payable',
        'owner_capital' => 'Owner Capital',
        'drawings' => 'Drawings',
        'sales_revenue' => 'Sales Revenue',
        'cost_of_goods_sold' => 'Cost of Goods Sold',
        'operating_expenses' => 'Operating Expenses',
        'brokerage_expense' => 'Brokerage Commission Expense',
        'unassigned_purchase_payable' => 'Unassigned Purchase Payable',
        'home_expenses' => 'Home Expenses',
        'other_income' => 'Other Income',
        'other_expenses' => 'Other Expenses',
        'partner_current_accounts' => 'Partner Current Accounts',
        'trading_account' => 'Trading A/C',
        'profit_loss_account' => 'Profit & Loss A/C',
        'partners_distribution' => 'Partners Distribution',
        'retained_earnings' => 'Retained Earnings',
    ];

    public const POSTING_ROLE_CATEGORIES = [
        'cash_in_hand' => 'assets',
        'cash_at_bank' => 'assets',
        'cheque_on_hand' => 'assets',
        'inventory' => 'assets',
        'input_tax' => 'assets',
        'output_tax' => 'taxes_statutory',
        'owner_capital' => 'equity',
        'drawings' => 'equity',
        'sales_revenue' => 'revenue',
        'cost_of_goods_sold' => 'cost_of_goods_sold',
        'operating_expenses' => 'operating_expenses',
        'brokerage_expense' => 'operating_expenses',
        'unassigned_purchase_payable' => 'liabilities',
        'home_expenses' => 'equity',
        'other_income' => 'other_income',
        'other_expenses' => 'operating_expenses',
        'partner_current_accounts' => 'equity',
        'trading_account' => 'equity',
        'profit_loss_account' => 'equity',
        'partners_distribution' => 'equity',
        'retained_earnings' => 'equity',
    ];

    public const POSTING_ROLE_NORMAL_BALANCES = [
        'home_expenses' => 'debit',
        'partner_current_accounts' => 'credit',
        'trading_account' => 'credit',
        'profit_loss_account' => 'credit',
        'partners_distribution' => 'credit',
        'retained_earnings' => 'credit',
    ];

    public const SYSTEM_CONTROLLED_CLOSING_ROLES = [
        'trading_account',
        'profit_loss_account',
        'partners_distribution',
        'retained_earnings',
    ];

    public const PARTY_TYPES = [
        'Buyer' => 'assets',
        'Supplier' => 'liabilities',
        'Broker' => 'liabilities',
        self::BROKERAGE_LEDGER => 'liabilities',
    ];

    /**
     * Control type for a party's separate brokerage account (e.g. "B.Ali" for party Ali).
     * These are Broker parties linked to a main party and live under Brokery Khata.
     */
    public const BROKERAGE_LEDGER = 'Brokerage';

    /**
     * Party types a user can pick a ledger code for directly.
     */
    public const SELECTABLE_PARTY_TYPES = ['Buyer', 'Supplier', 'Broker'];

    protected $fillable = [
        'code',
        'name',
        'category',
        'normal_balance',
        'parent_id',
        'party_type',
        'party_code_start',
        'party_code_end',
        'subaccount_code_start',
        'subaccount_code_end',
        'profit_share_percentage',
        'fixed_distribution_amount',
        'party_id',
        'posting_role',
        'is_active',
        'is_system',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'profit_share_percentage' => 'decimal:2',
            'fixed_distribution_amount' => 'decimal:2',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }
}
