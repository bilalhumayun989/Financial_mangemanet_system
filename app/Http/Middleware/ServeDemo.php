<?php

namespace App\Http\Middleware;

use App\Demo\DemoSite;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves every page of the software a second time under /demo, with the demo data of that browser.
 */
class ServeDemo
{
    public function __construct(private DemoSite $demo) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is(DemoSite::PATH, DemoSite::PATH.'/*')) {
            return $next($request);
        }

        $home = $request->getBaseUrl().'/'.DemoSite::PATH;
        $token = $request->cookies->get(DemoSite::COOKIE);
        $hasToken = is_string($token) && preg_match('/^[A-Za-z0-9]{40}$/', $token) === 1;
        $file = $hasToken ? $this->demo->fileOf($token) : null;

        if ($file === null) {
            return $this->start($request, $home, $hasToken ? $token : null);
        }
        if ($request->query->has('start')) {
            return $this->private(redirect()->to($home));
        }

        $assets = config('app.asset_url');
        try {
            $this->demo->turnOn($file);
            URL::useAssetOrigin($assets ?: $request->root());

            return $this->private($next($this->underDemo($request, $home)));
        } finally {
            $this->demo->turnOff();
            app()->instance('request', $request);
            URL::useAssetOrigin($assets);
        }
    }

    /**
     * The first visit sets the cookie; only a browser that sends it back gets a database, so robots make none.
     */
    private function start(Request $request, string $home, ?string $token): Response
    {
        if (! $request->query->has('start')) {
            $token = Str::random(40);

            return $this->private(redirect()->to($home.'?start=1', 303)->withCookie(new Cookie(
                DemoSite::COOKIE, $token, now()->addDays(DemoSite::DAYS), $home, null, $request->isSecure(), true, false, 'lax',
            )));
        }
        if ($token === null) {
            return $this->private(response()->view('demo.message', ['message' => 'Your browser does not keep cookies. Turn them on for this website and try again.'], 400));
        }
        if (! $this->demo->create($token, (string) $request->ip())) {
            return $this->private(response()->view('demo.message', ['message' => 'Too many demos are open now. Try again later.'], 503));
        }

        return $this->private(redirect()->to($home));
    }

    /**
     * The same request with /demo as the folder of the software, so every link made from it stays in the demo.
     */
    private function underDemo(Request $request, string $home): Request
    {
        return $request->duplicate(server: [...$request->server->all(), 'SCRIPT_NAME' => $home, 'SCRIPT_FILENAME' => $home]);
    }

    private function private(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
