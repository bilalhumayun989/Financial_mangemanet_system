<?php

namespace Tests\Feature;

use App\Demo\DemoSite;
use App\Models\BusinessEntry;
use App\Models\Party;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signInAsOwner = false;

    private static string $folder;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // Kept between the tests of this class, because the sample data takes some seconds to make.
        self::$folder = sys_get_temp_dir().'/qyh-demo-test-'.getmypid();
    }

    public static function tearDownAfterClass(): void
    {
        (new Filesystem)->deleteDirectory(self::$folder);
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.disks.local.root' => self::$folder]);
        File::delete(File::glob(self::$folder.'/demo/*.*.*.*.sqlite'));
    }

    /**
     * Opens /demo like a new browser and gives back its cookie.
     */
    private function newBrowser(): string
    {
        $cookie = $this->get('/demo')->assertRedirect('/demo?start=1')->getCookie(DemoSite::COOKIE, false);
        $this->assertSame('/demo', $cookie->getPath());
        $this->assertTrue($cookie->isHttpOnly());
        $this->inDemo($cookie->getValue(), 'GET', '?start=1')->assertRedirect('/demo');

        return $cookie->getValue();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function inDemo(string $browser, string $method, string $path, array $data = []): TestResponse
    {
        return $this->call($method, '/demo'.$path, $data, [DemoSite::COOKIE => $browser]);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $read
     * @return T
     */
    private function inDataOf(string $browser, callable $read): mixed
    {
        $demo = app(DemoSite::class);
        $demo->turnOn($demo->fileOf($browser));
        try {
            return $read();
        } finally {
            $demo->turnOff();
        }
    }

    public function test_every_page_has_sample_data_without_a_login(): void
    {
        $browser = $this->newBrowser();

        $counts = $this->inDataOf($browser, fn () => BusinessEntry::query()->get()->countBy('page')->merge([
            'unposted' => BusinessEntry::query()->where('posted', false)->count(),
            'confirmed' => BusinessEntry::query()->whereNotNull('confirmed_at')->count(),
            'buyers' => Party::query()->where('type', 'Buyer')->count(), 'suppliers' => Party::query()->where('type', 'Supplier')->count(),
            'brokers' => Party::query()->where('type', 'Broker')->count(), 'yarns' => DB::table('yarn_qualities')->count(),
            'counts' => DB::table('cash_reconciliations')->count(), 'users' => User::query()->count(), 'roles' => DB::table('roles')->count(),
        ])->all());
        foreach (['purchase-contract', 'purchase-voucher', 'sale-contract', 'sale-voucher', 'cash-payment', 'cash-receipt', 'journal-voucher', 'cash-detail', 'capital-tracking', 'business-expenses', 'home-expenses', 'unposted', 'confirmed', 'buyers', 'suppliers', 'brokers', 'yarns', 'counts', 'users', 'roles'] as $name) {
            $this->assertGreaterThanOrEqual(7, $counts[$name], $name);
            $this->assertLessThanOrEqual(13, $counts[$name], $name);
        }

        foreach (collect(config('access.groups'))->collapse() as $page => [, $route, $parameters]) {
            $this->inDemo($browser, 'GET', route($route, $parameters, false))
                ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Sample data only', false);
        }
        $this->inDemo($browser, 'GET', '')->assertSee('Yarn Varieties: 10')->assertViewHas('sale', fn (float $sale) => $sale > 0)
            ->assertViewHas('monthlyProfit', fn ($profit) => $profit->sum() > 0)->assertDontSee('id="oversold-stock"', false);
        $this->assertSame([0.0, 0.0], $this->inDataOf($browser, fn () => [
            round(DB::table('journal_lines')->get()->sum(fn ($line) => (float) $line->debit - (float) $line->credit), 2),
            (float) DB::table('journal_lines')->get()->filter(fn ($line) => (float) $line->debit < 0 || (float) $line->credit < 0)->count(),
        ]));
    }

    public function test_what_is_entered_stays_in_that_browser_only(): void
    {
        $real = Party::create(['type' => 'Buyer', 'name' => 'REAL BUYER']);
        $first = $this->newBrowser();
        $second = $this->newBrowser();

        $this->inDemo($first, 'POST', '/business/home-expenses', ['entry_date' => today()->toDateString(), 'description' => 'TYPED BY FIRST', 'amount' => 100])
            ->assertRedirect(url('/demo/business/home-expenses'));

        $this->inDemo($first, 'GET', '/business/home-expenses')->assertSee('TYPED BY FIRST')->assertSee('Demo_Home_1');
        $this->inDemo($second, 'GET', '/business/home-expenses')->assertDontSee('TYPED BY FIRST')->assertSee('Demo_Home_1');
        $this->inDemo($first, 'GET', '/parties')->assertSee('Demo_Buyer_1')->assertDontSee('REAL BUYER');

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame([$real->id], Party::query()->pluck('id')->all());
        $this->assertSame(0, BusinessEntry::query()->count());
        $this->assertSame(0, User::query()->count());
    }

    public function test_links_and_forms_stay_in_the_demo_and_the_real_software_still_needs_a_login(): void
    {
        $browser = $this->newBrowser();
        $page = $this->inDemo($browser, 'GET', '')->assertOk();
        preg_match_all('~(?:href|action)="(https?://[^"]+)"~', $page->getContent(), $links);
        foreach (preg_grep('~fonts\.g|\.(?:ico|svg|png|js)\b~', $links[1], PREG_GREP_INVERT) as $link) {
            $this->assertStringStartsWith(url('/demo'), $link);
        }
        $page->assertSee(asset('logo.svg'), false)->assertSee('demo-fm-dash-notes')->assertDontSee('Log out</button>', false);

        $this->inDemo($browser, 'GET', '/login')->assertRedirect(url('/demo'));
        $this->inDemo($browser, 'GET', '/forgot-password')->assertRedirect(url('/demo'));
        $this->call('GET', '/', [], [DemoSite::COOKIE => $browser])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->owner()->create())->get('/')->assertOk()->assertSee('Log out')->assertDontSee('Sample data only')->assertSee("'fm-dash-notes'", false);
    }

    public function test_a_demo_ends_after_seven_days(): void
    {
        $browser = $this->newBrowser();
        $file = app(DemoSite::class)->fileOf($browser);

        $this->travel(6)->days();
        $this->inDemo($browser, 'GET', '')->assertOk();
        $this->travel(25)->hours();
        $this->inDemo($browser, 'POST', '/business/home-expenses', ['description' => 'x'])->assertRedirect('/demo?start=1');
        $this->newBrowser();
        $this->assertFileDoesNotExist($file);
    }

    public function test_a_browser_without_cookies_and_too_many_demos_are_refused(): void
    {
        $this->get('/demo?start=1')->assertStatus(400)->assertSee('does not keep cookies');
        $this->assertSame([], File::glob(self::$folder.'/demo/*.*.*.*.sqlite'));

        for ($number = 0; $number < 20; $number++) {
            $this->assertTrue(app(DemoSite::class)->create(Str::random(40), '127.0.0.1'));
        }
        $this->inDemo(Str::random(40), 'GET', '?start=1')->assertStatus(503)->assertSee('Too many demos');
        $this->assertTrue(app(DemoSite::class)->create(Str::random(40), '127.0.0.2'));
    }

    public function test_an_update_of_the_software_keeps_an_open_demo(): void
    {
        $browser = $this->newBrowser();
        $file = app(DemoSite::class)->fileOf($browser);
        $old = preg_replace('~\.[0-9a-f]{12}\.sqlite$~', '.000000000000.sqlite', $file);
        File::move($file, $old);

        $this->inDemo($browser, 'GET', '/parties')->assertOk()->assertSee('Demo_Buyer_1');
        $this->assertFileExists($file);
        $this->assertFileDoesNotExist($old);
    }

    #[TestWith(['2027-01-01'])]
    #[TestWith(['2027-03-01'])]
    #[TestWith(['2027-08-15'])]
    #[TestWith(['2027-12-31'])]
    public function test_the_sample_data_can_be_made_on_any_day(string $day): void
    {
        $this->travelTo($day.' 09:00:00');
        $browser = $this->newBrowser();

        $this->inDemo($browser, 'GET', '')->assertOk()->assertDontSee('id="oversold-stock"', false);
        $this->inDemo($browser, 'GET', '?range=year')->assertOk()->assertSee('Yarn Varieties: 10');
        $dates = $this->inDataOf($browser, fn () => BusinessEntry::query()->pluck('entry_date'));
        $this->assertSame([substr($day, 0, 4), $day], [$dates->min()->format('Y'), $dates->max()->toDateString()]);
    }
}
