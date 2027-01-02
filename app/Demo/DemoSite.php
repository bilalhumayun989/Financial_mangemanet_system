<?php

namespace App\Demo;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use RuntimeException;

/**
 * The demo at /demo. Every browser gets a database file of its own, copied from a file with sample data
 * and deleted after seven days. While the demo is on, nothing reads or writes the real database.
 *
 * A file of a browser is named <browser>.<time it ends>.<address it came from>.<migrations>.sqlite
 */
class DemoSite
{
    public const PATH = 'demo';

    public const COOKIE = 'qyh_demo';

    public const DAYS = 7;

    private const CONNECTION = 'demo';

    /**
     * Files of 1 to 2 MB each, so strangers cannot fill the disk.
     */
    private const MAX_BROWSERS = 500;

    private const MAX_NEW_PER_HOUR = 20;

    private const MAX_PAGES_PER_FILE = 5120;

    /** @var array<string, mixed>|null The settings of the real software while the demo is on. */
    private ?array $realSettings = null;

    private ?CarbonImmutable $endsAt = null;

    public function isOn(): bool
    {
        return $this->realSettings !== null;
    }

    public function endsAt(): ?CarbonImmutable
    {
        return $this->endsAt;
    }

    /**
     * The name of something kept in the browser itself, which the demo and the real software would share.
     */
    public function browserKey(string $key): string
    {
        return $this->isOn() ? 'demo-'.$key : $key;
    }

    /**
     * The database file of a browser, or null when it has none or its seven days are over.
     */
    public function fileOf(string $token): ?string
    {
        $file = File::glob($this->folder().'/'.$this->browserId($token).'.*.sqlite')[0] ?? null;

        return $file !== null && $this->endOf($file) > now()->getTimestamp() ? $file : null;
    }

    /**
     * Gives a browser its own copy of the sample data. False when too many demos are open.
     */
    public function create(string $token, string $ip): bool
    {
        return $this->locked(function () use ($token, $ip): bool {
            if ($this->fileOf($token) !== null) {
                return true;
            }
            $this->deleteEnded();
            $address = substr(hash_hmac('sha256', $ip, (string) config('app.key')), 0, 12);
            $open = collect(File::glob($this->folder().'/*.*.*.*.sqlite'));
            $lastHour = now()->addDays(self::DAYS)->subHour()->getTimestamp();
            $fromAddress = $open->filter(fn (string $file): bool => str_contains(basename($file), ".{$address}.") && $this->endOf($file) > $lastHour);
            if ($open->count() >= self::MAX_BROWSERS || $fromAddress->count() >= self::MAX_NEW_PER_HOUR) {
                return false;
            }

            $ends = now()->addDays(self::DAYS)->getTimestamp();
            $file = $this->folder().'/'.implode('.', [$this->browserId($token), $ends, $address, $this->migrations(), 'sqlite']);
            File::copy($this->sampleFile(), $file.'.new');
            File::move($file.'.new', $file);

            return true;
        });
    }

    /**
     * Switches this request to a demo file. Always followed by turnOff().
     */
    public function turnOn(string $file): void
    {
        $this->connect($file);
        if ($this->migrationsOf($file) === $this->migrations()) {
            return;
        }

        // The software was updated after this browser opened the demo.
        $file = $this->locked(function () use ($file): string {
            $parts = explode('.', basename($file));
            $updated = $this->folder().'/'.implode('.', [$parts[0], $parts[1], $parts[2], $this->migrations(), 'sqlite']);
            if (File::exists($file)) {
                Artisan::call('migrate', ['--database' => self::CONNECTION, '--force' => true]);
                DB::purge(self::CONNECTION);
                File::move($file, $updated);
            }

            return $updated;
        });
        $this->connect($file);
    }

    public function turnOff(): void
    {
        if ($this->realSettings === null) {
            return;
        }
        $settings = $this->realSettings;
        $this->realSettings = null;
        $this->endsAt = null;
        DB::purge(self::CONNECTION);
        config($settings);
        $this->forgetServices();
    }

    private function connect(string $file): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            throw new RuntimeException('The demo needs the PHP extension pdo_sqlite on this server.');
        }
        $settings = [
            'database.default' => self::CONNECTION,
            'database.connections.'.self::CONNECTION => [
                'driver' => 'sqlite', 'database' => $file, 'prefix' => '', 'foreign_key_constraints' => true,
                'busy_timeout' => 10000, 'journal_mode' => null, 'synchronous' => 'off', 'transaction_mode' => 'IMMEDIATE',
                'pragmas' => ['max_page_count' => self::MAX_PAGES_PER_FILE],
            ],
            'session.driver' => 'database',
            'session.connection' => self::CONNECTION,
            'session.cookie' => 'qyh_demo_session',
            'session.path' => '/'.self::PATH,
            'session.lifetime' => self::DAYS * 24 * 60,
            'cache.default' => 'database',
            'cache.limiter' => null,
            'cache.stores.database.connection' => self::CONNECTION,
            'cache.stores.database.lock_connection' => self::CONNECTION,
            'queue.default' => 'sync',
            'mail.default' => 'array',
            // The real PIN must not be guessed here.
            'app.sale_do_override_pin' => null,
        ];
        $this->realSettings ??= collect($settings)->map(fn (mixed $value, string $key): mixed => config($key))->all();
        DB::purge(self::CONNECTION);
        config($settings);
        $this->forgetServices();
        $this->endsAt = str_starts_with(basename($file), 'sample') ? null : CarbonImmutable::createFromTimestamp($this->endOf($file), config('app.timezone'));
    }

    /**
     * Services that were made with the other settings are made again when needed.
     */
    private function forgetServices(): void
    {
        Auth::forgetGuards();
        Session::forgetDrivers();
        Cache::forgetDriver('database');
        foreach (['session.store', 'redirect', 'cache.store', RateLimiter::class] as $service) {
            app()->forgetInstance($service);
        }
        Facade::clearResolvedInstances();
    }

    /**
     * The sample data, made again every day so its dates stay recent.
     */
    private function sampleFile(): string
    {
        $version = substr(hash('sha256', implode('|', [today()->toDateString(), $this->migrations(), hash_file('sha256', __DIR__.'/DemoData.php'), config('app.key')])), 0, 16);
        $file = $this->folder()."/sample-{$version}.sqlite";
        if (File::exists($file)) {
            return $file;
        }

        File::delete([...File::glob($this->folder().'/sample-*'), ...File::glob($this->folder().'/*.new')]);
        $unfinished = $this->folder()."/sample-{$version}.building";
        File::put($unfinished, '');
        $request = request();
        try {
            $this->connect($unfinished);
            Artisan::call('migrate', ['--database' => self::CONNECTION, '--force' => true]);
            app(DemoData::class)->fill();
        } finally {
            $this->turnOff();
            app()->instance('request', $request);
        }
        File::move($unfinished, $file);

        return $file;
    }

    private function deleteEnded(): void
    {
        foreach (File::glob($this->folder().'/*.*.*.*.sqlite') as $file) {
            if ($this->endOf($file) <= now()->getTimestamp()) {
                File::delete([$file, $file.'-journal']);
            }
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    private function locked(callable $work): mixed
    {
        $lock = fopen($this->folder().'/lock', 'c');
        flock($lock, LOCK_EX);
        try {
            return $work();
        } finally {
            fclose($lock);
        }
    }

    private function folder(): string
    {
        $folder = config('filesystems.disks.local.root').'/demo';
        File::ensureDirectoryExists($folder);

        return $folder;
    }

    private function browserId(string $token): string
    {
        return hash('sha256', $token);
    }

    private function endOf(string $file): int
    {
        return (int) explode('.', basename($file))[1];
    }

    private function migrationsOf(string $file): string
    {
        return explode('.', basename($file))[3];
    }

    private function migrations(): string
    {
        return substr(hash('sha256', implode('|', array_map(basename(...), File::glob(database_path('migrations/*.php'))))), 0, 12);
    }
}
