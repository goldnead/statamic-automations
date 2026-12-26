<?php

namespace Goldnead\StatamicAutomations\Tests;

use Goldnead\StatamicAutomations\ServiceProvider;
use Goldnead\StatamicAutomations\Tests\Feature\RouteParameterCollisionTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\User;
use Statamic\Providers\StatamicServiceProvider;
use Statamic\Testing\AddonTestCase;

use function Orchestra\Testbench\load_migration_paths;

/**
 * Booted through Statamic's own AddonTestCase rather than a hand-rolled
 * Testbench subclass. Core wires the provider order, the addon manifest, the
 * Inertia page paths and the Stache store locations there, and keeps doing so
 * across majors; a local copy of that wiring drifts the moment Statamic changes
 * any of it. Everything below is what this addon needs *in addition*.
 */
abstract class TestCase extends AddonTestCase
{
    use RefreshDatabase;

    protected string $addonServiceProvider = ServiceProvider::class;

    /**
     * Where this run's Stache content lives.
     *
     * Core's `PreventsSavingStacheItemsToDisk` is not used: it routes every
     * save into a dev-null directory, and a third of this suite creates a
     * collection, an entry or a user and then reads it back through the option
     * endpoints. What that trait is actually there to prevent — test content
     * landing in the repository — is handled by moving the stores into a
     * throwaway directory instead, which keeps both properties.
     */
    protected ?string $stacheRoot = null;

    protected function setUp(): void
    {
        parent::setUp();

        // AddonTestCase mocks the Nav facade but only declares `build` and
        // `clearCachedUrls`. This addon's bootAddon() calls `Nav::extend`, which
        // the partial mock then rejects outright. Nothing in this suite asserts
        // on the nav, so accepting the call is enough.
        Nav::shouldReceive('extend');

        // Statamic's AddonServiceProvider runs bootAddon() inside a
        // Statamic::booted(...) callback. Under the old hand-rolled Testbench
        // bed those callbacks never fired and this had to force the call. With
        // AddonTestCase the addon manifest is wired up properly and Statamic
        // boots the addon itself — forcing it a second time registered every
        // event listener twice, which showed up as one entry save producing two
        // automation runs. Left as an assertion instead of a call: if a future
        // Statamic stops booting the addon here, the whole feature suite would
        // otherwise fail in a hundred confusing ways.
        expect(app('router')->getRoutes()->getByName('statamic.cp.statamic-automations.automations.index'))
            ->not->toBeNull('The addon provider did not boot; bootAddon() never ran.');
    }

    /**
     * The addon's own tables, plus whatever a subclass adds through
     * {@see extraMigrationPaths()}.
     *
     * This hook, not setUp(), on purpose. Testbench runs RefreshDatabase
     * inside parent::setUp(); a loadMigrationsFrom() call made after it sees
     * the database already migrated and falls back to migrating those paths
     * itself for this one test and rolling them back in tearDown, and the
     * rollback resets RefreshDatabase's "migrated" flag, so the NEXT test
     * runs migrate:fresh over every migration again. Paths registered here
     * are merely added to the one migrate:fresh per process.
     *
     * load_migration_paths() rather than loadMigrationsFrom(): from the
     * second test on, the flag is already set when this hook runs and
     * loadMigrationsFrom() would migrate and roll back again. The application
     * is new for every test, so the paths must be registered every time, but
     * they must never be run here.
     */
    protected function defineDatabaseMigrations(): void
    {
        load_migration_paths($this->app, [
            __DIR__.'/../database/migrations',
            ...$this->extraMigrationPaths(),
        ]);
    }

    /**
     * Further migration paths of one test bed.
     *
     * @return list<string>
     */
    protected function extraMigrationPaths(): array
    {
        return [];
    }

    /**
     * Run a test body that changes the schema (drops a table or a column).
     *
     * Under MySQL DDL commits implicitly, so what the body did survives the
     * rollback RefreshDatabase relies on and every later test would meet a
     * damaged schema. Marking the database as not migrated makes the next test
     * run migrate:fresh again. Under SQLite in memory it costs nothing.
     */
    protected function schemaWasChanged(): void
    {
        RefreshDatabaseState::$migrated = false;
    }

    /**
     * Core's list plus brand-context, which every model's HasBrand trait needs
     * and which must boot before this addon's provider.
     */
    protected function getPackageProviders($app): array
    {
        $providers = parent::getPackageProviders($app);

        array_splice(
            $providers,
            array_search(StatamicServiceProvider::class, $providers, true) + 1,
            0,
            [\Goldnead\BrandContext\ServiceProvider::class]
        );

        return $providers;
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if ($this->stacheRoot !== null && is_dir($this->stacheRoot)) {
            $this->deleteDirectory($this->stacheRoot);
            $this->stacheRoot = null;
        }
    }

    private function deleteDirectory(string $path): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($path);
    }

    /**
     * AddonTestCase points every Stache store at `tests/__fixtures__/content`
     * and does it *after* `defineEnvironment()` has run, so the override has to
     * live here to win. Writing there would leave test content in the working
     * tree, so each run gets a throwaway directory under the system temp dir
     * and tearDown removes it.
     */
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $this->stacheRoot = sys_get_temp_dir().'/statamic-automations-stache-'.bin2hex(random_bytes(6));

        foreach ((array) $app['config']->get('statamic.stache.stores', []) as $handle => $store) {
            if (! isset($store['directory'])) {
                continue;
            }

            $app['config']->set(
                'statamic.stache.stores.'.$handle.'.directory',
                $this->stacheRoot.'/'.$handle
            );
        }
    }

    protected function defineEnvironment($app): void
    {
        // Several suites create more than one user (permission checks compare a
        // super user against a regular one), which the Solo edition refuses.
        $app['config']->set('statamic.editions.pro', true);

        // Stable APP_KEY so Crypt-based casts (EncryptedJson) work in tests.
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        // The suite runs on SQLite by default — fast, no service required.
        // Hosts run MySQL, and the two databases disagree about things that
        // matter here (typed datetimes, fractional-second precision, what
        // `->change()` actually does). Set AUTOMATIONS_TEST_DB=mysql plus the
        // usual DB_* variables to run the same suite against a real server:
        //
        //   AUTOMATIONS_TEST_DB=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
        //   DB_DATABASE=automations_test DB_USERNAME=root DB_PASSWORD=secret \
        //   vendor/bin/pest
        $driver = env('AUTOMATIONS_TEST_DB', 'sqlite');

        $app['config']->set('database.default', $driver);
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            // SQLite ignores foreign keys unless asked to enforce them, and a
            // suite that runs with them off is blind to a whole class of
            // defect: it accepts rows a real install would reject, and it
            // never performs the ON DELETE SET NULL / CASCADE the schema
            // promises. That is how a test came to assert on an orphaned run
            // with a dangling automation_id — a row MySQL refuses outright,
            // and a data shape production can never reach.
            'foreign_key_constraints' => true,
        ]);

        if ($driver === 'mysql') {
            $app['config']->set('database.connections.mysql', array_merge(
                $app['config']->get('database.connections.mysql', []),
                [
                    'driver' => 'mysql',
                    'host' => env('DB_HOST', '127.0.0.1'),
                    'port' => env('DB_PORT', '3306'),
                    'database' => env('DB_DATABASE', 'automations_test'),
                    'username' => env('DB_USERNAME', 'root'),
                    'password' => env('DB_PASSWORD', ''),
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                ],
            ));
        }

        // Use Statamic's flat-file user repository so feature tests can create
        // real CP super users and hit the authenticated CP routes.
        $app['config']->set('statamic.users.repository', 'file');
    }

    /**
     * Statamic registers addon CP routes inside Statamic::booted callbacks
     * that orchestra/testbench doesn't fire. For feature tests we mount them
     * ourselves under the `statamic.cp.` name prefix and `/cp` URL prefix that
     * production uses, so `cp_route('statamic-automations.*')` resolves exactly
     * as it does in a real Control Panel.
     */
    protected function defineRoutes($router): void
    {
        // The addon's own CP routes are NOT mounted here any more. Statamic
        // mounts them itself from the provider's $routes property now that
        // AddonTestCase gives the addon a real manifest; doing it here as well
        // registered every route twice under the same name.
        $this->mountStandInSiblingRoutes($router);
    }

    /**
     * Stand-ins for the routes of a sibling addon installed next to this one.
     *
     * They belong to the bed rather than to the test that reads them because a
     * sibling registers its routes the same way this addon does: at boot, and
     * therefore ahead of Statamic's `{segments?}` frontend catch-all. A route
     * added later — from inside a test body — is shadowed by that catch-all and
     * answers 404 no matter what the bindings do, which would make the check
     * pass for the wrong reason.
     *
     * Each one does nothing but echo its own parameter. If this addon binds a
     * name they use, the echo never happens: the binder resolves the value
     * against this addon's repository first, finds nothing, and aborts 404 —
     * precisely what LeadHub's delete button did.
     *
     * @see RouteParameterCollisionTest
     */
    protected function mountStandInSiblingRoutes($router): void
    {
        $router->middleware(SubstituteBindings::class)
            ->group(function ($router) {
                foreach (static::NAMES_A_SIBLING_MIGHT_USE as $name) {
                    $router->get(
                        'sibling-probe/'.$name.'/{'.$name.'}',
                        fn ($value) => (string) $value
                    );
                }
            });
    }

    /**
     * Generic names a sibling addon could plausibly put in one of its own
     * routes. `automation` heads the list because this addon bound it until
     * 1.6.0; `rule` and `template` are not hypothetical either — LeadHub
     * shipped `{rule}` and lost its edit and its delete to a sibling's binding.
     *
     * @var list<string>
     */
    public const NAMES_A_SIBLING_MIGHT_USE = [
        'automation', 'rule', 'template', 'webhook', 'endpoint', 'handle', 'id', 'slug', 'record',
    ];

    /**
     * Create and authenticate a Statamic super user — the standard actor for
     * CP feature tests. Mirrors how a real Control Panel request is made.
     */
    protected function actingAsSuperUser(): \Statamic\Contracts\Auth\User
    {
        $user = User::make()
            ->email('admin@example.com')
            ->makeSuper();
        $user->save();

        $this->actingAs($user);

        return $user;
    }
}
