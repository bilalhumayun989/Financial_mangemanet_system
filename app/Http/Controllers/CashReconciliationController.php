<?php

namespace App\Http\Controllers;

use App\Accounting\CashReconciler;
use App\Accounting\ChartAccountService;
use App\Models\CashReconciliation;
use App\Models\ChartAccount;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashReconciliationController extends Controller
{
    public function __construct(private ChartAccountService $accounts) {}

    public function index(Request $request, CashReconciler $reconciler): View
    {
        $opening = $reconciler->opening();
        $date = $this->shownDate($request, $opening);
        $unposted = $reconciler->unpostedEntries($date);

        return view('accounts.cash-reconciliation', [
            'opening' => $opening,
            'date' => $date,
            'books' => $reconciler->bookBalances($date),
            'accounts' => $reconciler->handAccounts(),
            'banks' => $this->accounts->bankAccounts(),
            'bankBooks' => $reconciler->bankBalances($date),
            'unpostedCount' => $unposted->count(),
            'unpostedFrom' => $unposted->first()?->entry_date,
            'log' => CashReconciliation::query()->with('user')->latest('id')->get(),
        ]);
    }

    public function store(Request $request, CashReconciler $reconciler): RedirectResponse
    {
        $opening = $reconciler->opening();
        if (! $opening) {
            throw ValidationException::withMessages(['reconciled_on' => 'Enter the opening balance first.']);
        }
        $data = $this->validated($request, $opening);
        $saved = $reconciler->record(CarbonImmutable::parse($data['reconciled_on']), (float) $data['counted_cash'], (float) $data['counted_cheque'], $this->typedBanks($data), $data['notes'] ?? null, $request->user());
        $isSame = array_filter(array_column($saved->results(), 'difference')) === [];

        return redirect()->route('cash-reconciliation.index', ['date' => $data['reconciled_on']])
            ->with($isSame ? 'success' : 'warning', $isSame ? 'Reconciled: everything is the same.' : 'Saved with a difference. See the log below.');
    }

    public function storeOpening(Request $request, CashReconciler $reconciler): RedirectResponse
    {
        if ($reconciler->opening()) {
            throw ValidationException::withMessages(['reconciled_on' => 'The opening balance is already saved. Use “Change opening balance”.']);
        }

        return $this->saveOpening($request, $reconciler);
    }

    public function updateOpening(Request $request, CashReconciler $reconciler): RedirectResponse
    {
        abort_unless((bool) $reconciler->opening(), 404);

        return $this->saveOpening($request, $reconciler);
    }

    private function saveOpening(Request $request, CashReconciler $reconciler): RedirectResponse
    {
        $data = $this->validated($request);
        $reconciler->saveOpening(CarbonImmutable::parse($data['reconciled_on']), (float) $data['counted_cash'], (float) $data['counted_cheque'], $this->typedBanks($data), $data['notes'] ?? null, $request->user());

        return redirect()->route('cash-reconciliation.index')->with('success', 'Opening balance saved.');
    }

    /**
     * Today, or the date asked for when it is between the opening balance and today.
     */
    private function shownDate(Request $request, ?CashReconciliation $opening): CarbonImmutable
    {
        $asked = $request->query('date');
        $date = is_string($asked) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $asked) && strtotime($asked) !== false
            ? CarbonImmutable::parse($asked)
            : CarbonImmutable::today();
        $date = $date->min(CarbonImmutable::today());

        return $opening ? $date->max($opening->reconciled_on->toImmutable()) : $date;
    }

    /**
     * The banks a balance was typed for. An empty box means the bank is left out.
     *
     * @param  array{banks?: array<int, string|null>|null}  $data
     * @return array<int, float>
     */
    private function typedBanks(array $data): array
    {
        return array_map(floatval(...), array_filter($data['banks'] ?? [], fn (?string $amount): bool => $amount !== null));
    }

    /**
     * @return array{reconciled_on: string, counted_cash: string, counted_cheque: string, banks?: array<int, string|null>|null, notes?: string|null}
     */
    private function validated(Request $request, ?CashReconciliation $opening = null): array
    {
        $banks = $this->accounts->bankAccounts();

        return $request->validate([
            'reconciled_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.($opening?->reconciled_on->toDateString() ?? '2000-01-01')],
            'counted_cash' => ['required', 'numeric', 'min:0', 'max:999999999999', 'decimal:0,2'],
            'counted_cheque' => ['required', 'numeric', 'min:0', 'max:999999999999', 'decimal:0,2'],
            'banks' => ['nullable', 'array:'.$banks->pluck('id')->implode(',')],
            'banks.*' => ['nullable', 'numeric', 'between:-999999999999,999999999999', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'banks.array' => 'Choose a bank from the list.',
            'reconciled_on.before_or_equal' => 'The date cannot be after today.',
            'reconciled_on.after_or_equal' => $opening
                ? 'The date cannot be before the opening balance ('.$opening->reconciled_on->format('d/m/Y').').'
                : 'Choose a date from the year 2000 onwards.',
        ], [
            'reconciled_on' => 'date', 'counted_cash' => 'cash in hand', 'counted_cheque' => 'cheques in hand', 'notes' => 'remarks',
            ...$banks->mapWithKeys(fn (ChartAccount $bank): array => ["banks.{$bank->id}" => $bank->name]),
        ]);
    }
}
