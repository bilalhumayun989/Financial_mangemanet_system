<?php

/*
 * Every page a role can be given, in the order of the top menu. The page names are the same as in
 * config/business.php → shortcuts. A page that is not listed here can only be opened by the owner.
 *
 * page => [label, route name, route parameters, actions]
 */
$entry = ['see', 'add', 'edit', 'delete', 'print'];
$report = ['see', 'print'];

return [
    'actions' => [
        'see' => 'See',
        'add' => 'Add',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'print' => 'Print',
    ],

    /*
     * What "Edit" means on pages where nothing is typed.
     */
    'edit_labels' => [
        'dashboard' => 'Confirm D.O.',
        'day-book' => 'Post / Unpost',
        'year-end:profit-loss' => 'Close / Reopen year',
        'cash-reconciliation' => 'Change opening balance',
    ],

    'groups' => [
        'Main' => [
            'dashboard' => ['Dashboard', 'dashboard', [], ['see', 'edit', 'print']],
            'parties' => ['Add Party', 'parties.index', [], $entry],
            'searching-program' => ['Search Entries', 'business.page', ['page' => 'searching-program'], $report],
        ],
        'Accounts' => [
            'cash-payment' => ['Cash Payment', 'business.page', ['page' => 'cash-payment'], $entry],
            'cash-receipt' => ['Cash Receipt', 'business.page', ['page' => 'cash-receipt'], $entry],
            'journal-voucher' => ['Journal Voucher', 'business.page', ['page' => 'journal-voucher'], $entry],
            'cash-reconciliation' => ['Cash Reconciliation', 'cash-reconciliation.index', [], ['see', 'add', 'edit', 'print']],
            'cash-detail' => ['Cash Detail', 'business.page', ['page' => 'cash-detail'], $entry],
            'capital-tracking' => ['Capital Tracking', 'business.page', ['page' => 'capital-tracking'], $entry],
        ],
        'Year-end Statements' => [
            'year-end:trading' => ['Trading A/C', 'year-end.index', ['statement' => 'trading'], $report],
            'year-end:profit-loss' => ['Year-end Profit & Loss', 'year-end.index', ['statement' => 'profit-loss'], ['see', 'edit', 'print']],
            'year-end:business-expenses' => ['Business Expenses Statement', 'year-end.index', ['statement' => 'business-expenses'], $report],
            'year-end:home-expenses' => ['Home Expense Statement', 'year-end.index', ['statement' => 'home-expenses'], $report],
            'year-end:partners-distribution' => ['Partners Distribution', 'year-end.index', ['statement' => 'partners-distribution'], $report],
            'year-end:balance-sheet' => ['Year-end Balance Sheet', 'year-end.index', ['statement' => 'balance-sheet'], $report],
        ],
        'Purchase' => [
            'purchase-contract' => ['Purchase Contract', 'business.page', ['page' => 'purchase-contract'], $entry],
            'purchase-voucher' => ['Purchase Voucher', 'business.page', ['page' => 'purchase-voucher'], $entry],
        ],
        'Expense' => [
            'business-expenses' => ['Business Expense', 'business.page', ['page' => 'business-expenses'], $entry],
            'home-expenses' => ['Home Expenses', 'business.page', ['page' => 'home-expenses'], $entry],
            'expense-ledger' => ['Expense Ledger', 'accounts.report', ['report' => 'expense-ledger'], $report],
        ],
        'Sale' => [
            'sale-contract' => ['Sale Contract', 'business.page', ['page' => 'sale-contract'], $entry],
            'sale-voucher' => ['Sale Voucher / D.O.', 'business.page', ['page' => 'sale-voucher'], $entry],
        ],
        'Reports' => [
            'day-book' => ['Day Book', 'accounts.report', ['report' => 'day-book'], ['see', 'edit', 'print']],
            'income-statement' => ['Income Statement', 'accounts.report', ['report' => 'income-statement'], $report],
            'balance-sheet' => ['Balance Sheet', 'accounts.report', ['report' => 'balance-sheet'], $report],
            'asset-management' => ['Asset Management', 'accounts.report', ['report' => 'asset-management'], $report],
            'chart-of-accounts' => ['Chart of A/C', 'accounts.report', ['report' => 'chart-of-accounts'], ['see', 'add', 'edit', 'print']],
            'yarn-qualities' => ['Yarn Quality / SKU', 'yarn-qualities.index', [], ['see', 'add', 'edit', 'print']],
            'account-index' => ['Index', 'accounts.report', ['report' => 'account-index'], $report],
            'trial-balance' => ['Trial Balance', 'accounts.report', ['report' => 'trial-balance'], $report],
            'ledger-summary' => ['Ledger Summary', 'accounts.report', ['report' => 'ledger-summary'], $report],
            'selected-ledger' => ['Main Ledger', 'accounts.report', ['report' => 'selected-ledger'], $report],
            'selected-ledger-cash-flow' => ['Main Ledger (Cash Flow)', 'accounts.report', ['report' => 'selected-ledger-cash-flow'], $report],
            'cash-payment-report' => ['Cash Payment Report', 'accounts.report', ['report' => 'cash-payment-report'], $report],
            'cash-receipt-report' => ['Cash Receipt Report', 'accounts.report', ['report' => 'cash-receipt-report'], $report],
            'recovery-report' => ['Recovery Report', 'accounts.report', ['report' => 'recovery-report'], $report],
            'total-receivable' => ['Total Receivable', 'accounts.report', ['report' => 'total-receivable'], $report],
            'total-payable' => ['Total Payable', 'accounts.report', ['report' => 'total-payable'], $report],
            'monthly-brokerage' => ['Monthly Brokerage', 'accounts.report', ['report' => 'monthly-brokerage'], $report],
            'daily-sale-paper' => ['Daily Sale Paper', 'accounts.report', ['report' => 'daily-sale-paper'], $report],
            'purchase-paper' => ['Purchase Paper', 'accounts.report', ['report' => 'purchase-paper'], $report],
            'invoice-report' => ['Invoice Report', 'accounts.report', ['report' => 'invoice-report'], $report],
        ],
        'Stock' => [
            'stock-report' => ['Stock Report', 'accounts.report', ['report' => 'stock-report'], $report],
            'not-lifted-dos-setup' => ["Not Lifted D.O's (Set)", 'accounts.report', ['report' => 'not-lifted-dos-setup'], $report],
            'stock-not-lifted' => ['Stock Not Lifted', 'accounts.report', ['report' => 'stock-not-lifted'], $report],
        ],
    ],
];
