<?php

namespace Tests\Feature;

use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalEntryPageActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_entry_pages_render_global_exports_and_f7_f8_shortcut_hints(): void
    {
        foreach ([
            'cash-payment',
            'cash-receipt',
            'journal-voucher',
            'purchase-voucher',
            'purchase-contract',
            'sale-contract',
            'sale-voucher',
        ] as $page) {
            $response = $this->get(route('business.page', $page));

            $response->assertOk();
            $response->assertSee('data-tool-action="pdf"', false);
            $response->assertSee('data-tool-action="csv"', false);
            $response->assertSee('F7', false);
            $response->assertSee('F8', false);
            $response->assertSee('page-toolbar.js', false);
            $response->assertSee('data-page-key="'.$page.'"', false);
        }
    }

    public function test_a_date_with_a_wrong_year_is_refused(): void
    {
        $entry = ['description' => 'Stock receipt', 'yarn_type' => '30/1 Cotton'];

        foreach (['020261-01-01', '2612-08-15', '0026-08-15'] as $date) {
            $this->post(route('business.store', 'stock-inventory'), [...$entry, 'entry_date' => $date])->assertSessionHasErrors('entry_date');
        }
        $this->assertDatabaseCount('business_entries', 0);

        $this->post(route('business.store', 'stock-inventory'), [...$entry, 'entry_date' => '2026-01-01'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('business_entries', 1);
    }

    public function test_all_reports_render_global_export_actions(): void
    {
        foreach ([
            'income-statement',
            'balance-sheet',
            'asset-management',
            'chart-of-accounts',
            'account-index',
            'trial-balance',
            'ledger-summary',
            'selected-ledger',
            'selected-ledger-cash-flow',
            'expense-ledger',
            'day-book',
            'stock-report',
            'not-lifted-dos-setup',
            'stock-not-lifted',
            'daily-sale-paper',
            'purchase-paper',
            'invoice-report',
            'cash-payment-report',
            'cash-receipt-report',
            'recovery-report',
            'total-receivable',
            'total-payable',
            'monthly-brokerage',
        ] as $report) {
            $response = $this->get(route('accounts.report', $report));

            $response->assertOk();
            $response->assertSee('data-tool-action="pdf"', false);
            $response->assertSee('data-tool-action="csv"', false);
            $response->assertSee('data-tool-action="print"', false);
            $response->assertSee('Download PDF', false);
            $response->assertSee('Export CSV', false);
        }
    }

    public function test_stock_menu_uses_stock_report_and_removed_pages_are_unavailable(): void
    {
        $dashboard = $this->get(route('dashboard'));

        $dashboard->assertOk();
        $html = $dashboard->getContent();
        $stockHeading = strpos($html, '<div class="nav-drop-heading">Stock</div>');
        $reportsHeading = strpos($html, '<div class="nav-drop-heading">Main Reports</div>');
        $accountsHeading = strpos($html, '<div class="nav-drop-heading">Accounts</div>');
        $purchaseHeading = strpos($html, '<div class="nav-drop-heading">Purchase</div>');
        $this->assertNotFalse($stockHeading);
        $this->assertNotFalse($reportsHeading);
        $this->assertNotFalse($accountsHeading);
        $this->assertNotFalse($purchaseHeading);
        $stockMenu = substr($html, $stockHeading, $reportsHeading - $stockHeading);
        $accountsMenu = substr($html, $accountsHeading, $purchaseHeading - $accountsHeading);
        $this->assertStringContainsString('href="'.route('accounts.report', 'stock-report').'"', $stockMenu);
        $this->assertStringNotContainsString('href="'.route('year-end.index').'"', $accountsMenu);
        $this->assertStringNotContainsString('statement=other-expenses', $accountsMenu);
        foreach (['trading', 'profit-loss', 'business-expenses', 'home-expenses', 'partners-distribution', 'balance-sheet'] as $statement) {
            $this->assertStringContainsString(
                'href="'.route('year-end.index', ['statement' => $statement]).'"',
                $accountsMenu,
            );
        }
        foreach (['home-expenses', 'cash-detail', 'capital-tracking'] as $page) {
            $this->assertStringNotContainsString('href="'.route('business.page', $page).'"', $accountsMenu);
            $this->get(route('business.page', $page))->assertOk();
        }
        foreach (['cash-detail' => '.', 'capital-tracking' => '/', 'searching-program' => ';'] as $page => $key) {
            $dashboard->assertSee('href="'.route('business.page', $page).'" data-shortcut="'.$key.'"', false);
        }
        $dashboard->assertDontSee('Inventory Management');
        $dashboard->assertDontSee('Invoice Parties');

        foreach (['inventory-management', 'invoice-parties'] as $page) {
            $this->get(route('business.page', $page))->assertNotFound();
        }
    }

    public function test_confirmed_sale_vouchers_keep_a_receipt_print_action(): void
    {
        BusinessEntry::create([
            'page' => 'sale-voucher',
            'entry_date' => '2026-12-18',
            'voucher_number' => 'SV-0001',
            'delivery_order_number' => 'DO-0001',
            'contract_number' => 'SC-0001',
            'description' => 'Confirmed delivery',
            'amount' => 1250,
            'confirmed_at' => now(),
        ]);

        $response = $this->get(route('business.page', 'sale-voucher'));

        $response->assertOk();
        $response->assertSee('class="sv-rowbtn print-entry"', false);
        $response->assertSee('"voucher_number":"SV-0001"', false);
    }

    public function test_toolbar_javascript_is_not_visible_as_page_content(): void
    {
        $response = $this->get(route('business.page', 'cash-payment'));
        $html = $response->getContent();
        $visibleMarkup = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $visibleMarkup = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $visibleMarkup);
        $visibleText = strip_tags($visibleMarkup);

        $this->assertDoesNotMatchRegularExpression('/\$\{escapeHtml|function printRecord|function downloadCsv/', $visibleText);
    }

    public function test_cash_and_journal_vouchers_offer_f7_f8_and_drop_unused_fields(): void
    {
        foreach (['cash-payment', 'cash-receipt', 'journal-voucher', 'cash-detail', 'capital-tracking', 'business-expenses', 'home-expenses'] as $page) {
            $this->get(route('business.page', $page))
                ->assertOk()
                ->assertSee('window.entryHistoryEnabled=true', false)
                ->assertSee('window.entryPage=', false);
        }

        $this->get(route('business.page', 'cash-payment'))
            ->assertDontSee('id="cash-id"', false)
            ->assertDontSee('cash-account-list', false);
        $this->get(route('business.page', 'journal-voucher'))
            ->assertSee('id="debit_account_id"', false)
            ->assertSee('id="credit_account_id"', false)
            ->assertSee('data-money', false)
            ->assertDontSee('id="party_id"', false)
            ->assertDontSee('id="entry_type"', false)
            ->assertDontSee('id="quantity"', false)
            ->assertDontSee('id="unit_price"', false);
    }

    public function test_voucher_amounts_allow_at_most_two_decimals(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Two Decimal Supplier']);
        $cashVoucher = fn (string $amount) => [
            'entry_date' => '2026-12-18', 'party_id' => $supplier->id,
            'lines' => [['payment_method' => 'Cash', 'amount' => $amount]],
        ];

        $this->post(route('business.store', 'cash-payment'), $cashVoucher('10.555'))->assertSessionHasErrors('lines.0.amount');
        $this->post(route('business.store', 'cash-payment'), $cashVoucher('10.55'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('business_entries', ['page' => 'cash-payment', 'amount' => 10.55]);

        $cash = ChartAccount::query()->where('posting_role', 'cash_in_hand')->sole();
        $expense = ChartAccount::query()->where('posting_role', 'operating_expenses')->sole();
        $journal = fn (string $amount) => [
            'entry_date' => '2026-12-18', 'description' => 'Office expense',
            'debit_account_id' => $expense->id, 'credit_account_id' => $cash->id, 'amount' => $amount,
            'party_id' => $supplier->id, 'quantity' => 5,
        ];

        $this->post(route('business.store', 'journal-voucher'), $journal('99.999'))->assertSessionHasErrors('amount');
        $this->post(route('business.store', 'journal-voucher'), $journal('99.99'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('business_entries', [
            'page' => 'journal-voucher', 'amount' => 99.99, 'party_id' => null, 'quantity' => null, 'entry_type' => 'Journal',
        ]);
    }

    public function test_each_page_toolbar_offers_only_the_actions_that_page_needs(): void
    {
        $edit = ['new', 'save', 'clear', 'cancel', 'delete', 'undo', 'redo'];
        $entry = [...$edit, 'history', 'newer', 'edit', 'list', 'print', 'pdf', 'csv', 'help'];
        $report = ['go-back', 'refresh', 'run', 'reset-filters'];
        $export = ['print', 'pdf', 'csv', 'help'];
        $pages = [
            [route('dashboard'), ['refresh', ...$export]],
            [route('business.page', 'sale-voucher'), $entry],
            [route('business.page', 'purchase-contract'), $entry],
            [route('business.page', 'journal-voucher'), $entry],
            [route('business.page', 'home-expenses'), $entry],
            [route('business.page', 'cash-payment'), [...$edit, 'history', 'newer', 'edit', 'add-line', 'list', 'print', 'pdf', 'csv', 'help']],
            [route('parties.index'), [...$edit, 'history', 'newer', 'list', ...$export]],
            [route('yarn-qualities.index'), ['new', 'save', 'clear', 'undo', 'redo', 'list', ...$export]],
            [route('accounts.report', ['report' => 'day-book', 'preview' => 1]), [...$report, ...$export]],
            [route('accounts.report', 'trial-balance'), [...$report, ...$export]],
            [route('year-end.index'), [...$report, ...$export]],
        ];

        foreach ($pages as [$url, $expected]) {
            preg_match_all('/data-tool-action="([a-z-]+)"/', $this->get($url)->assertOk()->getContent(), $matches);
            $this->assertSame($expected, $matches[1], $url);
        }
    }

    public function test_toolbar_links_lead_to_the_next_step_and_back_to_the_chosen_filters(): void
    {
        $this->get(route('business.page', 'sale-voucher'))->assertSee('Post in Day Book')->assertSee('transaction=sale-voucher', false);
        $this->get(route('business.page', 'sale-contract'))->assertSee('Sale Voucher / D.O.')->assertDontSee('Post in Day Book');
        $this->get(route('accounts.report', ['report' => 'day-book', 'from' => '2026-01-01', 'to' => '2026-01-31', 'preview' => 1]))
            ->assertSee(e(route('accounts.report', ['report' => 'day-book', 'from' => '2026-01-01', 'to' => '2026-01-31'])), false)
            ->assertSee('Change filters');
        $this->get(route('accounts.report', 'day-book'))->assertDontSee('Change filters');
    }

    public function test_every_saved_list_can_be_searched_by_name_and_date_without_reloading(): void
    {
        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Filter Supplier']);
        foreach (['cash-payment', 'cash-receipt', 'purchase-voucher', 'purchase-contract', 'sale-contract', 'sale-voucher', 'journal-voucher', 'cash-detail', 'capital-tracking', 'business-expenses', 'home-expenses'] as $page) {
            BusinessEntry::create([
                'page' => $page, 'entry_date' => '2026-03-15', 'voucher_number' => 'F-'.$page, 'reference' => 'F-'.$page,
                'party_id' => $supplier->id, 'description' => 'Filter row', 'quantity' => 2, 'amount' => 450,
            ]);

            // An old ?search= link fills the box; the page still holds every record for F8 and ?record=.
            $this->get(route('business.page', ['page' => $page, 'search' => 'nobody']))
                ->assertOk()
                ->assertSee('data-lf="from"', false)
                ->assertSee('data-lf="to"', false)
                ->assertSee('value="nobody"', false)
                ->assertSee('data-list-date="2026-03-15"', false)
                ->assertSee('data-list-amount="450"', false);
        }

        $this->get(route('parties.index'))->assertSee('data-list-filter="#party-list"', false)->assertDontSee('data-lf="from"', false);
        $this->get(route('yarn-qualities.index'))->assertSee('data-list-filter=".yq-table-panel"', false);
    }

    public function test_notes_narration_and_remarks_are_text_boxes_that_keep_their_lines(): void
    {
        foreach ([
            'sale-voucher' => ['remarks'],
            'purchase-voucher' => ['notes'],
            'sale-contract' => ['delivery_schedule', 'description', 'remarks'],
            'purchase-contract' => ['description', 'notes'],
            'cash-payment' => ['cash-remarks'],
            'cash-receipt' => ['cash-remarks'],
            'journal-voucher' => ['description', 'notes'],
            'home-expenses' => ['notes'],
        ] as $page => $fields) {
            $html = $this->get(route('business.page', $page))->assertOk()->assertSee('fmEnterMoves', false)->getContent();
            foreach ($fields as $field) {
                $this->assertMatchesRegularExpression('/<textarea[^>]* id="'.$field.'"/', $html, "{$page}: {$field}");
            }
        }

        $this->post(route('business.store', 'home-expenses'), [
            'entry_date' => now()->toDateString(),
            'description' => 'Electricity',
            'amount' => 500,
            'notes' => "First line\r\nSecond line",
        ])->assertSessionHasNoErrors();

        $this->assertStringContainsString("First line\r\nSecond line", BusinessEntry::query()->sole()->notes);
    }

    public function test_alt_shortcuts_follow_the_menu_order_and_every_menu_item_has_one(): void
    {
        $html = $this->get(route('parties.index'))->assertOk()->getContent();
        $menu = substr($html, strpos($html, '<nav class="app-nav"'));
        $menu = substr($menu, 0, strpos($menu, '</nav>'));
        preg_match_all('/<a class="(?:nav-drop-item|nav-menu-btn nav-direct)"[^>]*href="([^"]+)"([^>]*)>/', $menu, $links, PREG_SET_ORDER);

        $keys = [];
        $pages = [];
        foreach ($links as [, $url, $attributes]) {
            $this->assertSame(1, preg_match('/data-shortcut="(.)"/', $attributes, $match), "{$url} has no shortcut.");
            $keys[] = $match[1];
            $pages[$match[1]][] = $url;
        }
        $this->assertSame('123=4567890QWERTYUIOPASDFGHJKLZXC[]VBNM,-', implode('', array_unique($keys)));
        // One key opens one page. The year-end P&L is listed in two menus.
        $this->assertSame([route('year-end.index', ['statement' => 'profit-loss']), route('year-end.index')], $pages['5']);
        unset($pages['5']);
        foreach ($pages as $key => $urls) {
            $this->assertCount(1, array_unique($urls), "Alt+{$key} opens more than one page.");
        }

        $this->get(route('dashboard'))->assertSee('<kbd>Alt+T</kbd>', false)->assertSee('<kbd>Alt+1</kbd>', false);
        $this->get(route('business.page', 'purchase-contract'))->assertSee('Alt+0');
        $this->assertCount(44, array_unique(config('business.shortcuts')));
    }
}
