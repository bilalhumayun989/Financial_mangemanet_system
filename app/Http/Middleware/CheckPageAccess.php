<?php

namespace App\Http\Middleware;

use App\Models\BusinessEntry;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks every request against the user's role: which page it belongs to and what it does there.
 * A route that is not named here can only be used by the owner.
 */
class CheckPageAccess
{
    /**
     * Old entry types that are kept on another page now.
     */
    private const LEGACY_PAGES = ['delivery-order' => 'sale-voucher', 'drawings' => 'home-expenses'];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                abort(401, 'This login has been turned off. Ask the owner.');
            }

            return redirect()->route('login')->withErrors(['email' => 'This login has been turned off. Ask the owner.']);
        }

        [$page, $action] = $this->target($request);
        $request->attributes->set('access_page', $page);

        if (! $user->is_owner) {
            if ($page === 'dashboard' && $action === 'see' && ! $user->hasAccess('dashboard') && $user->homeUrl()) {
                return redirect()->to($user->homeUrl());
            }
            abort_unless($page !== null && $user->hasAccess($page, $action), 403, $this->refusal($page, $action));
            $this->checkSelectedEntries($request, $user);
        }

        return $next($request);
    }

    /**
     * @return array{0: string|null, 1: string} The page and the action on it.
     */
    private function target(Request $request): array
    {
        $statement = $request->query('statement', 'profit-loss');

        return match ($request->route()?->getName()) {
            'dashboard' => ['dashboard', 'see'],
            'reports.day-book.confirm' => ['dashboard', 'edit'],
            'parties.index' => ['parties', 'see'],
            'parties.store', 'parties.quick-store', 'parties.brokerage-account', 'banks.store' => ['parties', 'add'],
            'parties.update' => ['parties', 'edit'],
            'parties.destroy' => ['parties', 'delete'],
            'cash-reconciliation.index' => ['cash-reconciliation', 'see'],
            'cash-reconciliation.store', 'cash-reconciliation.opening.store' => ['cash-reconciliation', 'add'],
            'cash-reconciliation.opening.update' => ['cash-reconciliation', 'edit'],
            'yarn-qualities.index' => ['yarn-qualities', 'see'],
            'yarn-qualities.store' => ['yarn-qualities', 'add'],
            'yarn-qualities.update' => ['yarn-qualities', 'edit'],
            'chart-accounts.store' => ['chart-of-accounts', 'add'],
            'chart-accounts.update' => ['chart-of-accounts', 'edit'],
            'year-end.index' => ['year-end:'.(is_string($statement) && $statement !== '' ? $statement : 'profit-loss'), 'see'],
            'year-end.close', 'year-end.reopen' => ['year-end:profit-loss', 'edit'],
            'accounts.report' => [(string) $request->route('report'), 'see'],
            'reports.day-book.toggle-posted', 'reports.day-book.complete' => ['day-book', 'edit'],
            // Deleting in the Day Book needs Delete on the page of each entry; see checkSelectedEntries().
            'reports.day-book.selected' => ['day-book', $request->input('action') === 'delete' ? 'see' : 'edit'],
            'business.page' => [$this->entryPage($request), 'see'],
            'business.store' => [$this->entryPage($request), 'add'],
            'business.update' => [$this->entryPage($request), 'edit'],
            'business.destroy' => [$this->entryPage($request), 'delete'],
            default => [null, 'see'],
        };
    }

    private function entryPage(Request $request): string
    {
        $page = (string) $request->route('page');

        return self::LEGACY_PAGES[$page] ?? $page;
    }

    private function checkSelectedEntries(Request $request, User $user): void
    {
        if ($request->route()?->getName() !== 'reports.day-book.selected' || $request->input('action') !== 'delete') {
            return;
        }

        $entries = $request->input('entries');
        BusinessEntry::query()->whereIn('id', is_string($entries) ? explode(',', $entries) : [])->distinct()->pluck('page')
            ->each(function (string $page) use ($user): void {
                $page = self::LEGACY_PAGES[$page] ?? $page;
                abort_unless($user->hasAccess($page, 'delete'), 403, $this->refusal($page, 'delete'));
            });
    }

    private function refusal(?string $page, string $action): string
    {
        $label = $page === null ? null : collect(config('access.groups'))->collapse()->get($page)[0] ?? null;
        if ($label === null) {
            return 'Only the owner can open this page.';
        }
        $action = $action === 'edit' ? config("access.edit_labels.{$page}", 'Edit') : config("access.actions.{$action}");

        return "“{$action}” on {$label} is not allowed for your role. Ask the owner if you need it.";
    }
}
