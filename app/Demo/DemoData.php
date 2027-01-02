<?php

namespace App\Demo;

use App\Accounting\CashReconciler;
use App\Accounting\ChartAccountService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\Party;
use App\Models\Role;
use App\Models\User;
use App\Models\YarnQuality;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Made-up data for the demo: 7 to 13 entries on every page, all named Demo_…
 *
 * Entries are saved by the same routes as the forms, so numbers, stock and journals come out the same way.
 */
class DemoData
{
    private const CITIES = ['Faisalabad', 'Lahore', 'Karachi', 'Multan', 'Gujranwala', 'Sialkot'];

    private User $owner;

    private CarbonImmutable $start;

    public function __construct(private ChartAccountService $accounts, private CashReconciler $reconciler) {}

    public function fill(): void
    {
        // Pages open on this month or this year, so nothing is dated before 1 January.
        $this->start = today()->toImmutable()->subDays(60)->max(today()->toImmutable()->startOfYear());

        $this->users();
        $buyers = $this->parties('Buyer', 9);
        $suppliers = $this->parties('Supplier', 9);
        $brokers = $this->parties('Broker', 7);
        $banks = collect(range(1, 3))->map(fn (int $number): int => $this->accounts->openBankAccount("Demo_Bank_{$number}")->id);
        $this->partners();
        $yarns = $this->yarns();

        $this->reconciler->saveOpening($this->start, 1500000, 250000, 'Demo opening balance', $this->owner);
        $this->capital();
        $this->purchases($suppliers, $buyers, $brokers, $yarns);
        $this->sales($buyers, $suppliers, $brokers, $yarns);
        $this->cash($buyers, $suppliers, $banks);
        $this->expenses();
        $this->journals();
        $this->postInDayBook();
        $this->confirmSales();
        $this->cashCounts();
    }

    private function users(): void
    {
        $roles = collect([
            'Demo_Manager' => ['dashboard', 'parties', 'sale-voucher', 'purchase-voucher', 'day-book'],
            'Demo_Accountant' => ['dashboard', 'cash-payment', 'cash-receipt', 'journal-voucher', 'day-book'],
            'Demo_Cashier' => ['cash-payment', 'cash-receipt', 'cash-reconciliation'],
            'Demo_Sales' => ['parties', 'sale-contract', 'sale-voucher'],
            'Demo_Purchase' => ['parties', 'purchase-contract', 'purchase-voucher'],
            'Demo_Store' => ['stock-report', 'stock-not-lifted'],
            'Demo_Viewer' => ['dashboard', 'trial-balance', 'balance-sheet'],
        ])->map(fn (array $pages, string $name): int => Role::query()->create([
            'name' => $name,
            'permissions' => Role::cleanPermissions(array_fill_keys($pages, ['see', 'add', 'print'])),
        ])->id)->values();

        // Nobody logs in with these, so one quick hash of a random password is enough for all.
        $password = Hash::make(Str::random(40), ['rounds' => 4]);
        $this->owner = User::query()->create(['name' => 'Demo_Owner', 'email' => 'demo_owner@example.com', 'password' => $password, 'is_owner' => true, 'is_active' => true]);
        foreach ($roles as $index => $role) {
            $number = $index + 1;
            User::query()->create(['name' => "Demo_User_{$number}", 'email' => "demo_user_{$number}@example.com", 'password' => $password, 'role_id' => $role, 'is_owner' => false, 'is_active' => true]);
        }
    }

    /**
     * @return Collection<int, Party>
     */
    private function parties(string $type, int $count): Collection
    {
        $header = $this->accounts->accountHeaders()->firstWhere('party_type', $type);
        foreach (range(1, $count) as $number) {
            $this->send('parties.store', [], [
                'account_header' => $header->id,
                'name' => "Demo_{$type}_{$number}",
                'phone' => sprintf('0300 00000%02d', $number),
                'city' => self::CITIES[$number % count(self::CITIES)],
                'address' => "Demo address {$number}",
                'opening_balance' => $type === 'Broker' ? 0 : $number % 3 * 25000,
                'credit_limit' => $type === 'Buyer' ? 50000000 : 0,
            ]);
        }

        return Party::query()->where('type', $type)->whereNull('main_party_id')->orderBy('id')->get()->toBase();
    }

    private function partners(): void
    {
        foreach ([1, 2] as $number) {
            $header = $this->accounts->accountHeaders()->firstWhere('posting_role', 'partner_current_accounts');
            $this->accounts->openAccountUnder($header, "Demo_Partner_{$number}", null, '50');
        }
    }

    /**
     * @return Collection<int, YarnQuality>
     */
    private function yarns(): Collection
    {
        foreach (['10/ S', '16/ S', '20/ S', '20/ P', '30/ S', '30/ P', '40/ S', '52/ S', '60/ S', '80/ S'] as $index => $count) {
            $this->send('yarn-qualities.store', [], ['name' => $count.' DEMO_YARN_'.($index + 1), 'sku' => (string) (9001 + $index)]);
        }

        return YarnQuality::query()->where('sku', '>=', '9001')->orderBy('id')->get()->toBase();
    }

    private function capital(): void
    {
        foreach (range(1, 8) as $number) {
            $this->enter('capital-tracking', $number, 8, ['description' => "Demo_Capital_{$number}", 'entry_type' => 'Deposit', 'amount' => 200000 + $number * 50000]);
        }
    }

    /**
     * @param  Collection<int, Party>  $suppliers
     * @param  Collection<int, Party>  $buyers
     * @param  Collection<int, Party>  $brokers
     * @param  Collection<int, YarnQuality>  $yarns
     */
    private function purchases(Collection $suppliers, Collection $buyers, Collection $brokers, Collection $yarns): void
    {
        foreach (range(1, 9) as $number) {
            $yarn = $yarns[$number - 1];
            $this->enter('purchase-contract', $number, 9, [
                'party_id' => $suppliers[$number - 1]->id, 'broker_id' => $brokers[$number % 7]->id,
                'yarn_type' => $yarn->name, 'quality_code' => $yarn->sku, 'quantity' => 300 + $number * 20, 'unit_price' => $this->cost($number - 1),
                'payment_terms' => '30 days', 'notes' => "Demo_Purchase_Contract_{$number}",
            ]);
        }

        $contracts = BusinessEntry::query()->where('page', 'purchase-contract')->orderBy('id')->pluck('reference');
        foreach (range(1, 13) as $number) {
            $index = ($number - 1) % 10;
            $isInvoiced = $number <= 8;
            $this->enter('purchase-voucher', $number, 13, [
                ...$number <= 5
                    ? ['contract_number' => $contracts[$index]]
                    : ['party_id' => $suppliers[$number % 9]->id, 'yarn_type' => $yarns[$index]->name, 'quality_code' => $yarns[$index]->sku],
                'unit_price' => $this->cost($index),
                'quantity' => [92, 70, 84, 40, 62, 26, 41, 56, 12, 22, 60, 80, 45][$number - 1],
                'tax_percent' => $number % 2 ? 18 : 0,
                'invoice_party_id' => $isInvoiced ? $suppliers[($number + 2) % 9]->id : null,
                // Bags sold on to another party are not our stock, so the first ten fill the stock of every yarn.
                'sold_to_party_id' => $number > 10 ? $buyers[$number % 9]->id : null,
                'inventory_number' => "DEMO-BILTY-{$number}", 'notes' => "Demo_Purchase_{$number}",
            ]);
        }
    }

    /**
     * @param  Collection<int, Party>  $buyers
     * @param  Collection<int, Party>  $suppliers
     * @param  Collection<int, Party>  $brokers
     * @param  Collection<int, YarnQuality>  $yarns
     */
    private function sales(Collection $buyers, Collection $suppliers, Collection $brokers, Collection $yarns): void
    {
        foreach (range(1, 9) as $number) {
            $yarn = $yarns[$number - 1];
            $this->enter('sale-contract', $number, 9, [
                'party_id' => $buyers[$number - 1]->id, 'broker_id' => $brokers[$number % 7]->id, 'brokerage' => 40 + $number * 5,
                'yarn_type' => $yarn->name, 'quality_code' => $yarn->sku, 'quantity' => 80 + $number * 10, 'unit_price' => $this->cost($number - 1) + 8000,
                'due_date' => $this->day($number, 9)->addDays(45)->toDateString(), 'delivery_schedule' => 'Two deliveries',
                'payment_terms' => '30 days', 'notes' => "Demo_Sale_Contract_{$number}",
            ]);
        }

        $contracts = BusinessEntry::query()->where('page', 'sale-contract')->orderBy('id')->get();
        foreach (range(1, 13) as $number) {
            $index = ($number - 1) % 10;
            $contract = $number <= 5 ? $contracts[$index] : null;
            $buyer = $contract?->party_id ?? $buyers[$number % 9]->id;
            $this->enter('sale-voucher', $number, 13, [
                'contract_number' => $contract?->contract_number, 'party_id' => $buyer,
                'broker_id' => $contract ? null : $brokers[$number % 7]->id, 'brokerage' => $contract ? null : 50,
                'yarn_type' => $yarns[$index]->name, 'quality_code' => $yarns[$index]->sku,
                'quantity' => [60, 45, 70, 30, 55, 20, 35, 50, 4, 15, 25, 18, 10][$number - 1], 'unit_price' => $this->cost($index) + 8000 + $number * 100,
                'tax_percent' => $number % 2 ? 18 : 0,
                'invoice_party_id' => $number > 5 ? $suppliers[$number % 9]->id : null,
                'due_date' => $this->day($number, 13)->addDays(30)->toDateString(), 'notes' => "Demo_Sale_{$number}",
            ]);
        }
    }

    /**
     * @param  Collection<int, Party>  $buyers
     * @param  Collection<int, Party>  $suppliers
     * @param  Collection<int, int>  $banks
     */
    private function cash(Collection $buyers, Collection $suppliers, Collection $banks): void
    {
        foreach (['cash-receipt' => $buyers, 'cash-payment' => $suppliers] as $page => $parties) {
            foreach (range(1, 10) as $number) {
                $method = ['Cash', 'Bank', 'Cheque'][$number % 3];
                $this->enter($page, $number, 10, [
                    'party_id' => $parties[$number % 9]->id, 'notes' => 'Demo_'.($page === 'cash-receipt' ? 'Receipt' : 'Payment')."_{$number}",
                    'lines' => [[
                        'payment_method' => $method, 'amount' => ($page === 'cash-receipt' ? 180000 : 60000) + $number * 7500,
                        'bank_account_id' => $method === 'Bank' ? $banks[$number % 3] : null,
                        'cheque_number' => $method === 'Cheque' ? sprintf('DEMO-%04d', $number) : null,
                    ]],
                ]);
            }
        }
        foreach (['Cash In', 'Cash Out', 'Deposit', 'Withdrawal', 'Cash In', 'Cash Out', 'Deposit', 'Withdrawal'] as $index => $type) {
            $number = $index + 1;
            $this->enter('cash-detail', $number, 8, ['description' => "Demo_Cash_{$number}", 'entry_type' => $type, 'amount' => 10000 + $number * 2500]);
        }
    }

    private function expenses(): void
    {
        foreach (['Rent', 'Electricity', 'Loading', 'Office tea', 'Internet', 'Salary', 'Repair', 'Stationery', 'Fuel'] as $index => $name) {
            $this->enter('business-expenses', $index + 1, 9, ['description' => 'Demo_Expense_'.($index + 1)." · {$name}", 'amount' => 4000 + $index * 3500]);
        }
        foreach (['Groceries', 'School fee', 'Gas bill', 'Medicine', 'Fuel', 'Clothes', 'Repair', 'Water bill'] as $index => $name) {
            $this->enter('home-expenses', $index + 1, 8, ['description' => 'Demo_Home_'.($index + 1)." · {$name}", 'amount' => 3000 + $index * 2000]);
        }
    }

    private function journals(): void
    {
        $expenses = ChartAccount::query()->whereIn('name', ['Salaries and Wages', 'Rent and Utilities', 'Freight and Delivery'])->orderBy('id')->pluck('id');
        $cash = $this->accounts->activePostingAccount('cash_in_hand')->id;
        foreach (range(1, 8) as $number) {
            $this->enter('journal-voucher', $number, 8, [
                'description' => "Demo_Journal_{$number}", 'reference' => "DEMO-JV-{$number}", 'amount' => 5000 * $number,
                'debit_account_id' => $expenses[$number % $expenses->count()], 'credit_account_id' => $cash,
            ]);
        }
    }

    /**
     * Posts everything except the newest entry of each page, which stays to be tried out in the Day Book.
     */
    private function postInDayBook(): void
    {
        $waiting = BusinessEntry::query()->get(['id', 'page'])->groupBy('page')->map(fn (Collection $entries): int => $entries->max('id'));
        $this->send('reports.day-book.selected', [], [
            'action' => 'post',
            'entries' => BusinessEntry::query()->whereNotIn('id', $waiting)->pluck('id')->implode(','),
        ]);
    }

    /**
     * One posted D.O. stays on the Dashboard to be confirmed; four of the others are already lifted.
     */
    private function confirmSales(): void
    {
        $sales = BusinessEntry::query()->where('page', 'sale-voucher')->where('posted', true)->orderBy('id')->get()->slice(0, -1);
        foreach ($sales as $sale) {
            $this->send('reports.day-book.confirm', ['entry' => $sale->id]);
            BusinessEntry::query()->whereKey($sale->id)->update(['confirmed_at' => $sale->entry_date->setTime(12, 0)]);
        }
        $this->send('reports.day-book.selected', [], ['action' => 'complete', 'entries' => $sales->take(4)->pluck('id')->implode(',')]);
    }

    private function cashCounts(): void
    {
        foreach (range(1, 7) as $number) {
            $day = $this->day($number, 7);
            $books = $this->reconciler->bookBalances($day);
            $this->reconciler->record($day, [
                'counted_cash' => max(0, $books['cash'] - ($number === 4 ? 500 : 0)), 'counted_cheque' => max(0, $books['cheque']),
            ], "Demo_Count_{$number}", $this->owner);
        }
    }

    private function cost(int $yarn): int
    {
        return 18000 + $yarn * 2200;
    }

    /**
     * Half of a page's entries fall before this month and half in it, the last one today.
     */
    private function day(int $number, int $count): CarbonImmutable
    {
        $today = today()->toImmutable();
        $month = $today->startOfMonth()->max($this->start);
        $half = intdiv($count, 2);
        [$from, $to, $share] = $number <= $half
            ? [$this->start, $month->subDay()->max($this->start), $number / $half]
            : [$month, $today, ($number - $half) / ($count - $half)];

        return $from->addDays((int) floor($from->diffInDays($to) * $share));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function enter(string $page, int $number, int $count, array $data): void
    {
        $this->send('business.store', ['page' => $page], ['entry_date' => $this->day($number, $count)->toDateString(), ...$data]);
    }

    /**
     * Sends a form to the route's controller and stops with its message when something in it is wrong.
     *
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $data
     */
    private function send(string $route, array $parameters, array $data = []): void
    {
        $request = Request::create(route($route, $parameters, false), 'POST', array_filter($data, fn (mixed $value): bool => $value !== null));
        $request->setUserResolver(fn (): User => $this->owner);
        app()->instance('request', $request);

        $match = Route::getRoutes()->match($request);
        $request->setRouteResolver(fn () => $match);
        Route::substituteBindings($match);
        Route::substituteImplicitBindings($match);
        try {
            $match->run();
        } catch (ValidationException $exception) {
            throw new LogicException("The demo data does not fit {$route} any more: ".$exception->getMessage(), previous: $exception);
        }
    }
}
