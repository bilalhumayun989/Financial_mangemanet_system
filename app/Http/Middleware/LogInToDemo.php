<?php

namespace App\Http\Middleware;

use App\Demo\DemoSite;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nobody types a password in the demo: every visitor is the owner of their own sample data.
 */
class LogInToDemo
{
    public function __construct(private DemoSite $demo) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->demo->isOn()) {
            return $next($request);
        }
        if ($request->routeIs('login', 'login.store', 'logout', 'password.*')) {
            return redirect()->route('dashboard');
        }
        if (Auth::guest()) {
            Auth::login(User::query()->where('is_owner', true)->where('is_active', true)->orderBy('id')->firstOrFail());
        }

        return $next($request);
    }
}
