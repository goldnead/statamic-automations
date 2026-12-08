<?php

namespace Goldnead\StatamicAutomations;

use Goldnead\BrandContext\Map\MapObjectRegistry;
use Goldnead\BrandContext\Settings\SettingsRegistry;
use Goldnead\BrandContext\Simulation\PersonSources;
use Goldnead\StatamicAutomations\Console\Commands\PruneRuns;
use Goldnead\StatamicAutomations\Console\Commands\RunDueScheduledJobs;
use Goldnead\StatamicAutomations\Console\Commands\RunScheduledAutomations;
use Goldnead\StatamicAutomations\Console\Commands\SyncAutomations;
use Goldnead\StatamicAutomations\Contracts\AiClient;
use Goldnead\StatamicAutomations\Contracts\AutomationRepository;
use Goldnead\StatamicAutomations\Contracts\MailThumbnailRenderer;
use Goldnead\StatamicAutomations\Contracts\SenderIdentityResolver;
use Goldnead\StatamicAutomations\Engine\ConditionEvaluator;
use Goldnead\StatamicAutomations\Engine\FlowValidator;
use Goldnead\StatamicAutomations\Engine\NodeExecutor;
use Goldnead\StatamicAutomations\Engine\RunLogger;
use Goldnead\StatamicAutomations\Engine\TokenResolver;
use Goldnead\StatamicAutomations\Engine\TriggerDispatcher;
use Goldnead\StatamicAutomations\Engine\WorkflowRunner;
use Goldnead\StatamicAutomations\Export\AutomationExporter;
use Goldnead\StatamicAutomations\Export\AutomationFileSync;
use Goldnead\StatamicAutomations\Export\AutomationImporter;
use Goldnead\StatamicAutomations\Integrations\Affiliates\Triggers as AfT;
use Goldnead\StatamicAutomations\Integrations\Booking\Actions as BA;
use Goldnead\StatamicAutomations\Integrations\Booking\Triggers as BT;
use Goldnead\StatamicAutomations\Integrations\CalCom\Actions as CalA;
use Goldnead\StatamicAutomations\Integrations\CalCom\Triggers as CalT;
use Goldnead\StatamicAutomations\Integrations\CalDav\Actions as CalDavA;
use Goldnead\StatamicAutomations\Integrations\Courses\Triggers as CoT;
use Goldnead\StatamicAutomations\Integrations\Entitlements\Actions as EA;
use Goldnead\StatamicAutomations\Integrations\Entitlements\EntitlementsAdapter;
use Goldnead\StatamicAutomations\Integrations\Entitlements\Triggers as ET;
use Goldnead\StatamicAutomations\Integrations\Funnels\Triggers as FT;
use Goldnead\StatamicAutomations\Integrations\Insights\DurationP50;
use Goldnead\StatamicAutomations\Integrations\Insights\Failures;
use Goldnead\StatamicAutomations\Integrations\Insights\OptOuts;
use Goldnead\StatamicAutomations\Integrations\Insights\Runs;
use Goldnead\StatamicAutomations\Integrations\Insights\SuccessRate;
use Goldnead\StatamicAutomations\Integrations\IntegrationDetector;
use Goldnead\StatamicAutomations\Integrations\Invoices\Actions as IA;
use Goldnead\StatamicAutomations\Integrations\Invoices\InvoicesAdapter;
use Goldnead\StatamicAutomations\Integrations\Invoices\Triggers as IT;
use Goldnead\StatamicAutomations\Integrations\LeadHub\Actions as LH;
use Goldnead\StatamicAutomations\Integrations\LeadHub\LeadHubAdapter;
use Goldnead\StatamicAutomations\Integrations\LeadHub\LeadHubEventTriggers;
use Goldnead\StatamicAutomations\Integrations\LeadHub\Triggers as LHT;
use Goldnead\StatamicAutomations\Integrations\Map\AutomationMapObjects;
use Goldnead\StatamicAutomations\Integrations\Map\SimPersonSource;
use Goldnead\StatamicAutomations\Integrations\Marketing\Actions\SendCampaignAction;
use Goldnead\StatamicAutomations\Integrations\Marketing\Actions\SubscribeToListAction;
use Goldnead\StatamicAutomations\Integrations\Marketing\Actions\UnsubscribeFromListAction;
use Goldnead\StatamicAutomations\Integrations\Marketing\Triggers\CampaignSentTrigger;
use Goldnead\StatamicAutomations\Integrations\Marketing\Triggers\SubscriberConfirmedTrigger;
use Goldnead\StatamicAutomations\Integrations\Marketing\Triggers\SubscriberUnsubscribedTrigger;
use Goldnead\StatamicAutomations\Integrations\Notion\Actions as NoA;
use Goldnead\StatamicAutomations\Integrations\Offers\Triggers as OfT;
use Goldnead\StatamicAutomations\Integrations\Payments\Triggers as PT;
use Goldnead\StatamicAutomations\Integrations\VocalFlow\Actions as VfA;
use Goldnead\StatamicAutomations\Integrations\VocalFlow\Triggers as VfT;
use Goldnead\StatamicAutomations\Integrations\WebhookManager\WebhookManagerAdapter;
use Goldnead\StatamicAutomations\Integrations\WebhookManager\WebhookManagerSendAction;
use Goldnead\StatamicAutomations\Listeners\HandleCommerceEvent;
use Goldnead\StatamicAutomations\Listeners\HandleEntryPublished;
use Goldnead\StatamicAutomations\Listeners\HandleFormSubmitted;
use Goldnead\StatamicAutomations\Listeners\HandleFunnelOrPaymentEvent;
use Goldnead\StatamicAutomations\Listeners\HandleLeadHubEvent;
use Goldnead\StatamicAutomations\Listeners\HandleMarketingEvent;
use Goldnead\StatamicAutomations\Models\AutomationConnection;
use Goldnead\StatamicAutomations\Models\AutomationConnectionOperation;
use Goldnead\StatamicAutomations\Nodes\Actions\AddLogEntryAction;
use Goldnead\StatamicAutomations\Nodes\Actions\AddUserToGroupAction;
use Goldnead\StatamicAutomations\Nodes\Actions\AiGenerateAction;
use Goldnead\StatamicAutomations\Nodes\Actions\AssignUserRoleAction;
use Goldnead\StatamicAutomations\Nodes\Actions\CallAutomationAction;
use Goldnead\StatamicAutomations\Nodes\Actions\ComposeTextAction;
use Goldnead\StatamicAutomations\Nodes\Actions\CreateEntryAction;
use Goldnead\StatamicAutomations\Nodes\Actions\CreateTermAction;
use Goldnead\StatamicAutomations\Nodes\Actions\CreateUserAction;
use Goldnead\StatamicAutomations\Nodes\Actions\DeleteEntryAction;
use Goldnead\StatamicAutomations\Nodes\Actions\FetchAssetFromUrlAction;
use Goldnead\StatamicAutomations\Nodes\Actions\PublishEntryAction;
use Goldnead\StatamicAutomations\Nodes\Actions\SendEmailAction;
use Goldnead\StatamicAutomations\Nodes\Actions\SetGlobalValueAction;
use Goldnead\StatamicAutomations\Nodes\Actions\SetVariableAction;
use Goldnead\StatamicAutomations\Nodes\Actions\SimpleWebhookAction;
use Goldnead\StatamicAutomations\Nodes\Actions\UnpublishEntryAction;
use Goldnead\StatamicAutomations\Nodes\Actions\UpdateEntryAction;
use Goldnead\StatamicAutomations\Nodes\Actions\UpdateUserAction;
use Goldnead\StatamicAutomations\Nodes\Logic\BranchNode;
use Goldnead\StatamicAutomations\Nodes\Logic\DelayNode;
use Goldnead\StatamicAutomations\Nodes\Logic\FilterNode;
use Goldnead\StatamicAutomations\Nodes\Logic\LoopNode;
use Goldnead\StatamicAutomations\Nodes\Logic\ParallelNode;
use Goldnead\StatamicAutomations\Nodes\Logic\StopNode;
use Goldnead\StatamicAutomations\Nodes\Logic\SwitchNode;
use Goldnead\StatamicAutomations\Nodes\Logic\ThrottleNode;
use Goldnead\StatamicAutomations\Nodes\Logic\WaitForAutomationNode;
use Goldnead\StatamicAutomations\Nodes\Logic\WaitUntilNode;
use Goldnead\StatamicAutomations\Nodes\Logic\WaitUntilTimeNode;
use Goldnead\StatamicAutomations\Nodes\Triggers\AssetDeletedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\AssetSavedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\AssetUploadedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\EntryCreatedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\EntryDeletedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\EntryPublishedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\EntrySavedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\EntrySavingTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\FormSubmittedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\GlobalSetSavedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\ManualTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\NavSavedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\ScheduledTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\TermDeletedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\TermSavedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\UserDeletedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\UserRegisteredTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\UserSavedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\WebhookDeliveryFailedTrigger;
use Goldnead\StatamicAutomations\Nodes\Triggers\WebhookReceivedTrigger;
use Goldnead\StatamicAutomations\Registries\ActionRegistry;
use Goldnead\StatamicAutomations\Registries\ConnectionTemplateRegistry;
use Goldnead\StatamicAutomations\Registries\NodeRegistry;
use Goldnead\StatamicAutomations\Registries\OptionSourceRegistry;
use Goldnead\StatamicAutomations\Registries\TriggerRegistry;
use Goldnead\StatamicAutomations\Repositories\DatabaseAutomationRepository;
use Goldnead\StatamicAutomations\Repositories\FlatFileAutomationRepository;
use Goldnead\StatamicAutomations\Sending\BrandMailer;
use Goldnead\StatamicAutomations\Sending\BrandSenderIdentity;
use Goldnead\StatamicAutomations\Sequence\MailRules;
use Goldnead\StatamicAutomations\Support\AnthropicClient;
use Goldnead\StatamicAutomations\Support\BuiltInConnectionTemplates;
use Goldnead\StatamicAutomations\Support\HostGuard;
use Goldnead\StatamicAutomations\Support\OAuth2TokenService;
use Goldnead\StatamicAutomations\Support\OptionSources\NativeOptionSources;
use Goldnead\StatamicAutomations\Support\Settings;
use Goldnead\StatamicAutomations\Templates\TemplateRegistry;
use Goldnead\StatamicAutomations\Thumbnails\MailThumbnails;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\CachesRoutes;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Translation\Translator;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\Permission;
use Statamic\Providers\AddonServiceProvider;
use Throwable;

class ServiceProvider extends AddonServiceProvider
{
    /**
     * Statamic 6 Vite entry points. The compiled assets ship with the package
     * under resources/dist/build/ (built via `npm run build` in this package
     * directory). On install Statamic publishes them from there to the host's
     * public/vendor/<package>/build/ and serves them in the CP via the Vite
     * tag — so there is no end-user build step.
     *
     * No `@var` of its own: the parent's PHPDoc changed between Statamic 6
     * releases (`list<string>`, then a keyed array shape), and any type written
     * here is wrong against one of them. Inheriting it is right against both.
     */
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    /**
     * CP routes. Registering them through Statamic's `$routes` property (rather
     * than a manual loadRoutesFrom) mounts them under the Control Panel route
     * group: the `/cp` URL prefix, the `statamic.cp.` route-name prefix and the
     * CP authentication middleware are all applied by Statamic. This is what
     * makes `cp_route('statamic-automations.*')` resolve in the controllers and
     * navigation — a manual loadRoutesFrom registers bare names and 500s every
     * CP page.
     *
     * @var array<string, string>
     */
    protected $routes = [
        'cp' => __DIR__.'/../routes/cp.php',

        // Oeffentliche Routen: der Serien-Ausstieg aus dem Fuss einer Mail.
        // Statamic haengt sie in die `web`-Gruppe; das Praefix setzt die
        // Datei selbst, damit es konfigurierbar bleibt.
        'web' => __DIR__.'/../routes/web.php',
    ];

    /**
     * Register the addon's service container bindings.
     */
    public function register(): void
    {
        // Merge default config so it is available even if not published.
        $this->mergeConfigFrom(__DIR__.'/../config/automations.php', 'automations');

        // Mail tile on the canvas: a browser when there is one, else nothing.
        $this->app->singleton(MailThumbnailRenderer::class, fn () => MailThumbnails::detectRenderer());

        // Singleton registries — they hold runtime registration state.
        // Who a `send_email` node sends as, and over which transport. Bound to
        // an interface so a host that keeps sender identities somewhere other
        // than `brands.settings.mail` rebinds it instead of patching the
        // addon; the shipped implementation leaves a single-brand install
        // sending exactly as before.
        $this->app->singleton(SenderIdentityResolver::class, BrandSenderIdentity::class);
        $this->app->bind(AiClient::class, AnthropicClient::class);
        $this->app->singleton(BrandMailer::class);

        $this->app->singleton(TriggerRegistry::class);
        $this->app->singleton(ActionRegistry::class);
        $this->app->singleton(NodeRegistry::class);
        $this->app->singleton(OptionSourceRegistry::class);
        $this->app->singleton(HostGuard::class);
        $this->app->singleton(OAuth2TokenService::class);
        $this->app->singleton(ConnectionTemplateRegistry::class);
        $this->app->singleton(NativeOptionSources::class);

        // Integration helpers (cheap singletons; the underlying sister
        // addons are detected lazily).
        $this->app->singleton(IntegrationDetector::class);

        // No binding for Support\Settings any more: since 2026-09-06 it holds
        // no state at all — the baseline snapshot, the cache and the store live
        // in brand-context's SettingsManager, which is the singleton that
        // matters. Ours is four static methods and is never instantiated.
        $this->app->singleton(WebhookManagerAdapter::class);
        $this->app->singleton(LeadHubAdapter::class);
        $this->app->singleton(EntitlementsAdapter::class);
        $this->app->singleton(InvoicesAdapter::class);

        // Engine services. Most are stateless or use injected registries.
        $this->app->singleton(TokenResolver::class);
        $this->app->singleton(ConditionEvaluator::class);
        $this->app->singleton(FlowValidator::class);
        $this->app->singleton(RunLogger::class);
        $this->app->singleton(NodeExecutor::class);
        $this->app->singleton(WorkflowRunner::class);

        // Storage driver for automation definitions (database | flat_file).
        $this->app->singleton(
            AutomationRepository::class,
            function ($app) {
                $driver = (string) config('automations.storage.driver', 'database');

                return $driver === 'flat_file'
                    ? $app->make(FlatFileAutomationRepository::class)
                    : $app->make(DatabaseAutomationRepository::class);
            },
        );

        // Export / import services.
        $this->app->singleton(AutomationExporter::class);
        // Singleton so templates registered by other addons (e.g.
        // goldnead/statamic-marketing) survive until the CP reads the catalog.
        $this->app->singleton(TemplateRegistry::class);
        $this->app->singleton(AutomationImporter::class);
        $this->app->singleton(AutomationFileSync::class);

        // The public API entry point used by the Automations facade.
        $this->app->singleton('automations', function ($app) {
            return new Automations(
                $app->make(TriggerRegistry::class),
                $app->make(ActionRegistry::class),
                $app->make(NodeRegistry::class),
                $app->make(OptionSourceRegistry::class),
            );
        });
    }

    /**
     * Bootstrap any addon services.
     */
    public function bootAddon(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Announce this addon's settings to the shared layer, which does the
        // storing, validating, screen and config override itself — see
        // Support\Settings. In boot and not later: brand-context applies the
        // overrides in an `app->booted()` callback, and a registration made
        // after that point would never reach `config()` in this process.
        $this->app->make(SettingsRegistry::class)->register(Settings::class);

        // The automations as objects a funnels map can point at. Here in
        // bootAddon() for the same reason as the settings above.
        $this->app->make(MapObjectRegistry::class)
            ->register(AutomationMapObjects::class);

        // Which automations a real person has been through, for the dry run's "as it is for person X"
        // (brand-context 1.25). Read only; an older brand-context simply has no place to register it.
        if (class_exists(PersonSources::class)) {
            $this->app->make(PersonSources::class)->register(SimPersonSource::class);
        }

        // Resolve the {automationFlow} route parameter through the active
        // storage driver so flat-file definitions (which have no DB row) bind
        // too.
        //
        // The name is `automationFlow` and not `automation` because a
        // Route::bind() is registered on the router, not on this package: it
        // resolves that parameter name in every addon installed alongside, and
        // the losing route answers 404 without an error anywhere. So an addon
        // may only bind names that unambiguously belong to it — this addon's
        // prefix plus a capital. See tests/Feature/RouteParameterCollisionTest.
        Route::bind('automationFlow', function ($value) {
            return $this->app
                ->make(AutomationRepository::class)
                ->find($value) ?? abort(404);
        });

        // Both through the brand scope: an id from another brand is a 404.
        Route::bind('automationConnection', function ($value) {
            return AutomationConnection::query()->find($value) ?? abort(404);
        });

        Route::bind('automationConnectionOperation', function ($value) {
            return AutomationConnectionOperation::query()->whereHas('automationConnection')->find($value) ?? abort(404);
        });

        // Translations: PHP keys (backend) under the "statamic-automations"
        // namespace, plus JSON strings consumed by the Vue CP via __().
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'statamic-automations');

        // Die oeffentliche Seite des Serien-Ausstiegs. Bisher brachte das Addon
        // keine eigenen Blade-Ansichten mit.
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'statamic-automations');
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');
        $this->makeJsonTranslationsReachable();

        $this->publishes([
            __DIR__.'/../resources/lang' => $this->app->langPath('vendor/statamic-automations'),
        ], 'statamic-automations-translations');

        // CP routes are registered via the $routes property above, which mounts
        // them under Statamic's Control Panel route group automatically.

        $this->publishes([
            __DIR__.'/../config/automations.php' => config_path('automations.php'),
        ], 'statamic-automations-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'statamic-automations-migrations');

        // The compiled CP bundle (resources/dist/build/) is published
        // automatically by Statamic's AddonServiceProvider from the $vite
        // property above, under the package's publish tag — no manual
        // publishes() registration needed.

        $this->registerWebhookRoutes();

        $this->registerBuiltInOptionSources();
        $this->registerBuiltInNodes();
        $this->registerConnectionNodes();
        $this->registerConnectionTemplates();
        $this->registerOptionalIntegrations();
        $this->registerEventListeners();
        $this->registerEventTriggers();
        $this->registerPermissions();
        $this->registerNavigation();
        $this->registerCommands();
        $this->registerInsightsMetrics();
    }

    /**
     * Die Handles, die dieses Addon beisteuert, und die Klassen dahinter.
     *
     * Beides, damit die Registry den Klassennamen ablegen kann, ohne ein Objekt
     * zu bauen, nur um zu erfahren, wie es heisst. Den Handle zweimal zu
     * schreiben ist der Preis dafuer und die guenstigere Haelfte des Tauschs:
     * eine Installation mit zwanzig Addons wuerde sonst bei jedem Aufruf jede
     * Kennzahl jedes Addons instanziieren, auch auf Seiten, die keine davon
     * zeigen.
     *
     * Die Handles sind ab der Registrierung eingefroren — sie landen in
     * gespeicherten Ansichten und in URLs. Einen umzubenennen ist ein Bruch.
     *
     * @var array<class-string, string>
     */
    protected const INSIGHTS_METRICS = [
        Runs::class => 'automations.runs',
        Failures::class => 'automations.failures',
        SuccessRate::class => 'automations.success_rate',
        DurationP50::class => 'automations.duration_p50',
        OptOuts::class => 'automations.opt_outs',
    ];

    /**
     * Die Betriebszahlen dem Analytics-Addon anbieten, falls es da ist.
     *
     * Aus einem `app->booted()`-Rueckruf und nicht aus `bootAddon()`: die
     * Container-Bindungen des Geschwisters entstehen erst, wenn dessen eigener
     * Provider gebootet hat, und dieser hier kann vorher dran sein. Wer frueher
     * registriert, registriert ins Leere — ohne Fehler, mit einem leeren Schirm
     * als einzigem Hinweis, was die schlechteste Form dieses Fehlschlags ist.
     *
     * **Hier wirft nichts, nie.** Ein fehlendes, halb installiertes oder gerade
     * aktualisiertes Analytics-Addon darf ein paar Kacheln kosten, niemals einen
     * Lauf. Die drei Absicherungen sind je eine reale Spielart von „installiert,
     * aber nicht ganz": die Klasse kann fehlen, der Container kann die
     * Verwaltung nicht bauen, und eine aeltere Fassung des Geschwisters kann die
     * Fassade ohne diese Methode haben.
     *
     * Die Kennzahl-Klassen nennen den fremden Vertrag in ihrem `extends` und in
     * ihren Typangaben, was genau wegen der ersten Absicherung sicher ist: PHP
     * laedt eine Klasse, wenn etwas sie anfasst, und nichts fasst diese an,
     * solange die Fassade fehlt. Daher `suggest` in der composer.json und nicht
     * `require` — wer nur dieses Addon installiert, soll kein Analytics-Paket
     * mitgeschleppt bekommen.
     */
    /**
     * Make the JSON dictionary this addon just registered reachable from PHP.
     *
     * `loadJsonTranslationsFrom()` appends a directory to the file loader, but
     * Laravel's translator memoises a whole locale's merged JSON the first time
     * anything asks for a string — under `loaded['*']['*'][$locale]`, once. If
     * something translated before this provider booted, and in a Statamic
     * install something always has, that memo was built without this addon's
     * file and is never rebuilt. Measured on the studio playground 05.09.2026:
     * the loader offered 1831 keys, the translator held 1725 — the missing 106
     * were exactly this addon's, and `__('Steps')` answered "Steps" while
     * `__('Step')`, which statamic/cms owns, answered "Schritt".
     *
     * It stayed invisible for as long as every string the server produced was
     * handed to the Control Panel and translated a second time in the browser,
     * where the dictionary is complete. It stops being invisible the moment a
     * string carries a value: `__('Delete :count mails', ['count' => 2])`
     * substitutes on this side, so the result is no longer a key the browser
     * can look up, and the screen reads English.
     *
     * Dropping the memo is the whole fix. Groups are re-read lazily and the
     * merge order is unchanged, so what comes back is what Laravel would have
     * produced had nothing been cached early — for the siblings as well as for
     * this addon.
     *
     * ── The one thing it does throw away ──────────────────────────────────
     *
     * `Lang::addLines()` writes straight into that same memo, and nothing on
     * disk backs those lines up: a group or a JSON file is re-read on the next
     * lookup, an `addLines()` entry is simply gone. A package that seeds
     * translations at runtime and does so BEFORE this provider boots would lose
     * them, silently and only in that order.
     *
     * Nothing in the studio playground calls it (checked 05.09.2026, zero
     * callers across all installed packages), so this costs nothing here. It is
     * written down because the next person to install this addon somewhere else
     * cannot check that from inside it. If it ever bites, the narrower fix is to
     * drop only `loaded['*']['*']` — the JSON bucket — instead of everything.
     */
    protected function makeJsonTranslationsReachable(): void
    {
        // Nothing has asked for a translation yet, so there is no stale memo to
        // drop — and resolving the translator here just to clear it would be
        // this addon deciding when the container instantiates it.
        if (! $this->app->resolved('translator')) {
            return;
        }

        $translator = $this->app->make('translator');

        if ($translator instanceof Translator) {
            $translator->setLoaded([]);
        }
    }

    protected function registerInsightsMetrics(): void
    {
        $this->app->booted(function (): void {
            $facade = '\Goldnead\StatamicInsights\Facades\Insights';

            if (! class_exists($facade)) {
                return;
            }

            try {
                $manager = $facade::getFacadeRoot();

                // Am Objekt gefragt, nie an der Fassade: eine Fassade reicht
                // ueber `__callStatic` weiter und deklariert nichts von dem,
                // was sie weiterreicht — die Probe an der Fassade selbst ist
                // immer falsch.
                if (! is_object($manager) || ! method_exists($manager, 'registerMetric')) {
                    return;
                }

                foreach (self::INSIGHTS_METRICS as $class => $handle) {
                    $manager->registerMetric($class, $handle);
                }
            } catch (Throwable $e) {
                Log::warning('statamic-automations: the insights metrics could not be registered.', [
                    'exception' => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * Eingehende Webhooks von Diensten ausserhalb von Statamic.
     *
     * Bewusst nicht ueber Statamics `$routes['web']`-Eigenschaft, die alles in
     * die `statamic.web`-Gruppe haengt: die bringt CSRF-Schutz und Sitzung mit,
     * und ein fremder Server hat weder das eine noch das andere. Die Begruendung
     * in voller Laenge steht in routes/webhooks.php.
     *
     * Unter demselben Praefix wie die uebrigen oeffentlichen Routen des Addons,
     * damit ein Betrieb nur einen Pfad kennen muss.
     */
    protected function registerWebhookRoutes(): void
    {
        if ($this->app instanceof CachesRoutes && $this->app->routesAreCached()) {
            return;
        }

        // Ohne Middleware auf der Gruppe: die haengt je Dienst an der einzelnen
        // Route, damit ein zweiter Dienst nicht die Drosselung des ersten erbt.
        // Begruendung in voller Laenge in routes/webhooks.php.
        Route::prefix(config('automations.routes.prefix', '!/automations'))
            ->group(__DIR__.'/../routes/webhooks.php');
    }

    /**
     * Register Artisan commands. Only loaded inside the console kernel.
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncAutomations::class,
                PruneRuns::class,
                RunScheduledAutomations::class,
                RunDueScheduledJobs::class,
            ]);
        }

        // Run due scheduled automations every minute via Laravel's scheduler.
        $this->callAfterResolving(Schedule::class, function ($schedule) {
            $schedule->command('automations:run-scheduled')->everyMinute()->withoutOverlapping();
            // Resume runs whose delay/wait window has elapsed.
            $schedule->command('automations:run-due')->everyMinute()->withoutOverlapping();
            // Keep run storage bounded (runs.prune_after_days).
            $schedule->command('automations:prune')->dailyAt('03:15')->withoutOverlapping();
        });
    }

    /**
     * Register the built-in trigger / logic / action nodes.
     */
    protected function registerBuiltInNodes(): void
    {
        $enabled = config('automations.builtin_nodes', []);

        $triggers = [
            'manual' => ManualTrigger::class,
            'form_submitted' => FormSubmittedTrigger::class,
            'entry_published' => EntryPublishedTrigger::class,
            'entry_saved' => EntrySavedTrigger::class,
            'entry_created' => EntryCreatedTrigger::class,
            'entry_saving' => EntrySavingTrigger::class,
            'entry_deleted' => EntryDeletedTrigger::class,
            'term_saved' => TermSavedTrigger::class,
            'term_deleted' => TermDeletedTrigger::class,
            'user_registered' => UserRegisteredTrigger::class,
            'user_saved' => UserSavedTrigger::class,
            'user_deleted' => UserDeletedTrigger::class,
            'asset_uploaded' => AssetUploadedTrigger::class,
            'asset_saved' => AssetSavedTrigger::class,
            'asset_deleted' => AssetDeletedTrigger::class,
            'global_set_saved' => GlobalSetSavedTrigger::class,
            'nav_saved' => NavSavedTrigger::class,
            'scheduled' => ScheduledTrigger::class,

            // cal.com. Anders als die Geschwister-Addons ohne Erkennung: cal.com
            // ist ein Dienst und keine Klasse, es gibt nichts, wonach ein
            // `class_exists` suchen koennte. Der Anschluss bringt seine eigene
            // Route mit (siehe routes/webhooks.php) und haengt an nichts weiter,
            // also stehen die Auslöser im Editor wie jeder andere eingebaute
            // Knoten. Wer sie nicht will, schaltet sie ueber
            // `automations.builtin_nodes` einzeln ab.
            'cal_com.booking_created' => CalT\BookingCreatedTrigger::class,
            'cal_com.booking_requested' => CalT\BookingRequestedTrigger::class,
            'cal_com.booking_cancelled' => CalT\BookingCancelledTrigger::class,
            'cal_com.booking_rejected' => CalT\BookingRejectedTrigger::class,
            'cal_com.booking_rescheduled' => CalT\BookingRescheduledTrigger::class,

            // VocalFlow. Dieselbe Ueberlegung wie bei cal.com: ein Dienst und
            // keine Klasse, es gibt nichts, wonach ein `class_exists` suchen
            // koennte. Der Anschluss bringt seine eigenen Routen mit (siehe
            // routes/webhooks.php) und haengt an nichts weiter, also stehen die
            // Auslöser im Editor wie jeder andere eingebaute Knoten. Wer sie
            // nicht will, schaltet sie ueber `automations.builtin_nodes`
            // einzeln ab.
            'vocalflow.session_created' => VfT\SessionCreatedTrigger::class,
            'vocalflow.session_completed' => VfT\SessionCompletedTrigger::class,
            'vocalflow.session_published' => VfT\SessionPublishedTrigger::class,
            'vocalflow.task_created' => VfT\TaskCreatedTrigger::class,
            'vocalflow.task_updated' => VfT\TaskUpdatedTrigger::class,
            'vocalflow.task_assigned' => VfT\TaskAssignedTrigger::class,
            'vocalflow.task_deleted' => VfT\TaskDeletedTrigger::class,
        ];

        $logic = [
            'filter' => FilterNode::class,
            'branch' => BranchNode::class,
            'switch' => SwitchNode::class,
            'stop' => StopNode::class,
            'delay' => DelayNode::class,
            'wait_until' => WaitUntilNode::class,
            'wait_for_automation' => WaitForAutomationNode::class,
            'wait_until_time' => WaitUntilTimeNode::class,
            'loop' => LoopNode::class,
            'parallel' => ParallelNode::class,
            'throttle' => ThrottleNode::class,
            'set_variable' => SetVariableAction::class,
            'call_automation' => CallAutomationAction::class,
        ];

        $actions = [
            'send_email' => SendEmailAction::class,
            'send_webhook' => SimpleWebhookAction::class,
            'add_log_entry' => AddLogEntryAction::class,
            'create_entry' => CreateEntryAction::class,
            'update_entry' => UpdateEntryAction::class,
            'create_user' => CreateUserAction::class,
            'ai_generate' => AiGenerateAction::class,
            // Native Statamic operations (A6). Each is shipped through the same
            // public register API a third party would use — proving it works.
            'publish_entry' => PublishEntryAction::class,
            'unpublish_entry' => UnpublishEntryAction::class,
            'delete_entry' => DeleteEntryAction::class,
            'create_term' => CreateTermAction::class,
            'update_user' => UpdateUserAction::class,
            'assign_user_role' => AssignUserRoleAction::class,
            'add_user_to_group' => AddUserToGroupAction::class,
            'set_global_value' => SetGlobalValueAction::class,
            'compose_text' => ComposeTextAction::class,
            'fetch_asset_from_url' => FetchAssetFromUrlAction::class,

            // VocalFlow, die Gegenrichtung zu den Auslösern oben. Genau zwei,
            // die beiden Schritte des Onboardings; alles Weitere, was die
            // Partner-API kann, ist bewusst nicht gebaut (siehe
            // VocalFlowClient). Ohne hinterlegte Zugangsdaten tun beide nichts,
            // statt ins Leere zu rufen.
            'vocalflow.create_student' => VfA\CreateStudentAction::class,
            'vocalflow.grant_package' => VfA\GrantPackageAction::class,

            // cal.com, die Gegenrichtung zu den Auslösern oben. Drei, und
            // damit ist Schluss: die API v2 kann daneben verlegen,
            // bestaetigen, ablehnen, Terminarten und Verfuegbarkeiten
            // schreiben, Teams verwalten. Nichts davon ruft heute ein Ablauf.
            //
            // Ein Knoten "Terminarten holen" ist bewusst nicht dabei. Die
            // Kennung einer Terminart ist ein fester Wert in der Einrichtung
            // eines Ablaufs, nichts, was zur Laufzeit gesucht wird; die einzige
            // Stelle, die sie wirklich braucht, ist die Gegenprobe in
            // GetSlotsAction, und die holt sie sich selbst.
            //
            // Ohne hinterlegten API-Schluessel tun alle drei nichts, statt ins
            // Leere zu rufen. Die Auslöser bleiben davon unberuehrt: sie
            // brauchen den Schluessel nicht.
            'cal_com.cancel_booking' => CalA\CancelBookingAction::class,
            'cal_com.create_booking' => CalA\CreateBookingAction::class,
            'cal_com.get_slots' => CalA\GetSlotsAction::class,

            // CalDAV (2.23.0). The credential is a connection from the CP
            // (base URL = calendar collection, Basic auth), not an env key, so
            // each brand brings its own calendar. Without one both do nothing
            // and say so.
            'caldav.find_events' => CalDavA\FindEventsAction::class,
            'caldav.upsert_description_block' => CalDavA\UpsertDescriptionBlockAction::class,

            // Notion, read only: rows of a data source, pages by ID, the text
            // of a page. The credential is a connection (bearer auth), so
            // without one the nodes read nothing and say so.
            'notion.query_data_source' => NoA\QueryDataSourceAction::class,
            'notion.get_pages' => NoA\GetPagesAction::class,
            'notion.page_text' => NoA\PageTextAction::class,
        ];

        $automations = $this->app->make('automations');

        // Dogfood the public API: every built-in registers through the exact
        // same surface a third-party addon uses (registerTrigger / register
        // LogicNode / registerAction), with the handle-less overload. They are
        // marked built-in first so Pro-gating never skips them.
        foreach ($triggers as $key => $class) {
            if (($enabled[$key] ?? true) && class_exists($class)) {
                $automations->registerBuiltIn($class::handle())->registerTrigger($class);
            }
        }

        foreach ($logic as $key => $class) {
            if (($enabled[$key] ?? true) && class_exists($class)) {
                $automations->registerBuiltIn($class::handle())->registerLogicNode($class);
            }
        }

        foreach ($actions as $key => $class) {
            if (($enabled[$key] ?? true) && class_exists($class)) {
                $automations->registerBuiltIn($class::handle())->registerAction($class);
            }
        }
    }

    /** The templates that ship with the addon, through the public API like any other. */
    protected function registerConnectionTemplates(): void
    {
        $automations = $this->app->make('automations');

        foreach (BuiltInConnectionTemplates::all() as $handle => $template) {
            $automations->registerConnectionTemplate($handle, $template);
        }
    }

    /**
     * One action node per connection operation, `connection.<conn>.<op>`.
     *
     * Registered as a source and not handle by handle: the operations are
     * rows, and reading them here would query the database on every boot —
     * including every command that runs before `migrate`. The registry asks
     * when a handle with the prefix is looked up or the library is listed.
     */
    protected function registerConnectionNodes(): void
    {
        // The lookups are remembered in statics; a fresh application (a test,
        // an Octane worker's first boot) starts without them.
        AutomationConnectionOperation::flushCache();

        $this->app->make(NodeRegistry::class)->registerSource(
            AutomationConnectionOperation::NODE_PREFIX,
            fn (string $handle) => AutomationConnectionOperation::nodeEntryFor($handle),
            function () {
                foreach (AutomationConnectionOperation::allForLibrary() as $operation) {
                    yield $operation->nodeEntry();
                }
            },
        );
    }

    /**
     * Register the built-in `options_source` resolvers into the
     * OptionSourceRegistry — through the same public surface a third party
     * uses (`Automations::registerOptionSource`). Statamic-native sources are
     * registered under both the bare and the `statamic.`-prefixed spelling.
     */
    protected function registerBuiltInOptionSources(): void
    {
        /** @var Automations $automations */
        $automations = $this->app->make('automations');
        $native = NativeOptionSources::class;

        $map = [
            'forms' => 'forms',
            'collections' => 'collections',
            'sites' => 'sites',
            'entries' => 'entries',
            'taxonomies' => 'taxonomies',
            'terms' => 'terms',
            'users' => 'users',
            'roles' => 'roles',
            'groups' => 'userGroups',
            'blueprints' => 'blueprints',
            'assets' => 'assets',
            'asset_containers' => 'assetContainers',
            'globals' => 'globals',
        ];

        foreach ($map as $source => $method) {
            $resolver = fn ($request) => $this->app->make($native)->{$method}($request);
            // Both the bare handle and the historical statamic.-prefixed spelling.
            $automations->registerOptionSource($source, $resolver);
            $automations->registerOptionSource("statamic.{$source}", $resolver);
        }

        // Non-statamic / integration + addon sources (single spelling each).
        $automations->registerOptionSource('automations', fn ($request) => $this->app->make($native)->automations($request));
        $automations->registerOptionSource('email_templates.templates', fn ($request) => $this->app->make($native)->emailTemplates($request));
        $automations->registerOptionSource('leadhub.statuses', fn ($request) => $this->app->make($native)->leadHubStatuses($request));
        $automations->registerOptionSource('leadhub.tags', fn ($request) => $this->app->make($native)->leadHubTags($request));
        $automations->registerOptionSource('payments.products', fn ($request) => $this->app->make($native)->paymentProducts($request));
        $automations->registerOptionSource('funnels.funnels', fn ($request) => $this->app->make($native)->funnels($request));
        $automations->registerOptionSource('offers.offers', fn ($request) => $this->app->make($native)->offers($request));
        $automations->registerOptionSource('offers.pricing_options', fn ($request) => $this->app->make($native)->offerPricingOptions($request));
        $automations->registerOptionSource('courses.courses', fn ($request) => $this->app->make($native)->courses($request));
        $webhookDestinations = fn ($request) => $this->app->make($native)->webhookDestinations($request);
        $automations->registerOptionSource('webhook_manager.destinations', $webhookDestinations);
        $automations->registerOptionSource('webhooks', $webhookDestinations);
        $automations->registerOptionSource('connections', fn ($request) => AutomationConnection::options());
    }

    /**
     * Register custom event triggers declared in config
     * (`automations.event_triggers`). The programmatic path
     * (`Automations::registerEventTrigger()`) is available to any service
     * provider's boot(); this covers the zero-PHP, config-only path.
     */
    protected function registerEventTriggers(): void
    {
        $this->app->make('automations')->bootEventTriggersFromConfig();
    }

    /**
     * Conditionally register Webhook Manager + LeadHub triggers / actions
     * when the sister addons are installed.
     */
    protected function registerOptionalIntegrations(): void
    {
        /** @var IntegrationDetector $detector */
        $detector = $this->app->make(IntegrationDetector::class);
        /** @var Automations $automations */
        $automations = $this->app->make('automations');

        if ($detector->hasWebhookManager()) {
            $automations->registerBuiltIn(WebhookManagerSendAction::handle());
            $automations->action(WebhookManagerSendAction::handle(), WebhookManagerSendAction::class);

            foreach ([
                WebhookReceivedTrigger::class,
                WebhookDeliveryFailedTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }
        }

        if ($detector->hasLeadHub()) {
            // Triggers
            foreach ([
                LHT\LeadCreatedTrigger::class,
                LHT\LeadStatusChangedTrigger::class,
                LHT\LeadTagAddedTrigger::class,
                LHT\LeadNoteAddedTrigger::class,
                LHT\LeadFollowUpDueTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            // Actions
            foreach ([
                LH\CreateOrUpdateLeadAction::class,
                LH\ChangeLeadStatusAction::class,
                LH\AddLeadTagAction::class,
                LH\RemoveLeadTagAction::class,
                LH\AddLeadNoteAction::class,
                LH\CreateFollowUpAction::class,
                LH\CompleteFollowUpAction::class,
                LH\CreateTaskAction::class,
                LH\MoveStageAction::class,
                LH\UpsertOpportunityAction::class,
                LH\ChangeScoreAction::class,
            ] as $actionClass) {
                $automations->registerBuiltIn($actionClass::handle());
                $automations->action($actionClass::handle(), $actionClass);
            }

            // Score-changed event trigger (registered through the public
            // registerEventTrigger API). Guarded on the LeadHub event class.
            LeadHubEventTriggers::register($automations);

            // Fire LeadHub triggers from LeadHub's domain events. Without this,
            // the LeadHub trigger nodes are selectable but never actually run.
            $this->listenForSisterEvents(HandleLeadHubEvent::EVENT_TRIGGERS, HandleLeadHubEvent::class);
        }

        if ($detector->hasFunnels()) {
            foreach ([
                FT\FunnelCompletedTrigger::class,
                FT\FunnelFormSubmittedTrigger::class,
                FT\FunnelStepEnteredTrigger::class,
                FT\FunnelOfferAcceptedTrigger::class,
                FT\FunnelOfferDeclinedTrigger::class,
                FT\UpsellDeclinedTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            $this->listenForSisterEvents(
                HandleFunnelOrPaymentEvent::FUNNEL_TRIGGERS,
                HandleFunnelOrPaymentEvent::class,
            );
        }

        if ($detector->hasPayments()) {
            foreach ([
                PT\PaymentPaidTrigger::class,
                PT\PaymentFailedTrigger::class,
                PT\CheckoutAbandonedTrigger::class,
                PT\PaymentRefundedTrigger::class,
                PT\SubscriptionStartedTrigger::class,
                PT\SubscriptionRenewedTrigger::class,
                PT\SubscriptionCancelledTrigger::class,
                PT\SubscriptionEndedTrigger::class,
                PT\SubscriptionStartFailedTrigger::class,
                PT\SubscriptionPausedTrigger::class,
                PT\SubscriptionResumedTrigger::class,
                PT\SubscriptionPaymentUpcomingTrigger::class,
                PT\SubscriptionCardExpiringTrigger::class,
                PT\SubscriptionCardExpiredTrigger::class,
                PT\SubscriptionAttemptFailedTrigger::class,
                PT\SubscriptionPlanCompletedTrigger::class,
                PT\SubscriptionChangedTrigger::class,
                PT\SubscriptionReplacedTrigger::class,
                PT\CheckoutBlockedTrigger::class,
                PT\PaymentChargedBackTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            $this->listenForSisterEvents(
                HandleFunnelOrPaymentEvent::PAYMENT_TRIGGERS,
                HandleFunnelOrPaymentEvent::class,
            );
        }

        if ($detector->hasMarketing()) {
            foreach ([
                SubscriberConfirmedTrigger::class,
                SubscriberUnsubscribedTrigger::class,
                CampaignSentTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            foreach ([
                SubscribeToListAction::class,
                UnsubscribeFromListAction::class,
                SendCampaignAction::class,
            ] as $actionClass) {
                $automations->registerBuiltIn($actionClass::handle());
                $automations->action($actionClass::handle(), $actionClass);
            }

            // Fire marketing triggers from the addon's domain events.
            $this->listenForSisterEvents(HandleMarketingEvent::EVENT_TRIGGERS, HandleMarketingEvent::class);
        }

        if ($detector->hasEntitlements()) {
            foreach ([
                ET\EntitlementGrantedTrigger::class,
                ET\EntitlementRevokedTrigger::class,
                ET\EntitlementExpiredTrigger::class,
                ET\EntitlementRenewedTrigger::class,
                ET\EntitlementPendingTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            foreach ([
                EA\GrantEntitlementAction::class,
                EA\RevokeEntitlementAction::class,
                EA\CheckAccessAction::class,
                EA\RecentGrantAction::class,
            ] as $actionClass) {
                $automations->registerBuiltIn($actionClass::handle());
                $automations->action($actionClass::handle(), $actionClass);
            }

            $this->listenForSisterEvents(HandleCommerceEvent::ENTITLEMENT_TRIGGERS, HandleCommerceEvent::class);
        }

        if ($detector->hasBooking()) {
            foreach ([
                BT\BookingMadeTrigger::class,
                BT\BookingRequestedTrigger::class,
                BT\BookingCancelledTrigger::class,
                BT\BookingRescheduledTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            foreach ([
                BA\CheckBookingAction::class,
            ] as $actionClass) {
                $automations->registerBuiltIn($actionClass::handle());
                $automations->action($actionClass::handle(), $actionClass);
            }

            // Only one booking action, and it only reads: booking.check_booking
            // looks at the addon's table and writes nothing. There are no booking
            // write actions. The booking addon exposes no public way to create,
            // move or cancel a booking — its one public method takes a provider
            // webhook payload — and writing to the model directly would skip its
            // idempotency key and fire none of its events. An action that quietly
            // does the wrong thing is worse than none.

            $this->listenForSisterEvents(HandleCommerceEvent::BOOKING_TRIGGERS, HandleCommerceEvent::class);
        }

        if ($detector->hasInvoices()) {
            foreach ([
                IT\InvoiceIssuedTrigger::class,
                IT\CreditNoteIssuedTrigger::class,
                IT\InvoiceDeliveredTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            foreach ([
                IA\IssueInvoiceAction::class,
                IA\IssueCreditNoteAction::class,
            ] as $actionClass) {
                $automations->registerBuiltIn($actionClass::handle());
                $automations->action($actionClass::handle(), $actionClass);
            }

            $this->listenForSisterEvents(HandleCommerceEvent::INVOICE_TRIGGERS, HandleCommerceEvent::class);
        }

        if ($detector->hasCourses()) {
            foreach ([
                CoT\LearnerEnrolledTrigger::class,
                CoT\LessonCompletedTrigger::class,
                CoT\LessonUnlockedTrigger::class,
                CoT\QuizPassedTrigger::class,
                CoT\QuizFailedTrigger::class,
                CoT\CourseCompletedTrigger::class,
                CoT\DripPausedTrigger::class,
                CoT\DripResumedTrigger::class,
                CoT\CourseAccessSuspendedTrigger::class,
                CoT\CourseAccessRestoredTrigger::class,
                CoT\TeamMemberAddedTrigger::class,
                CoT\TeamMemberRemovedTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            $this->listenForSisterEvents(HandleCommerceEvent::COURSE_TRIGGERS, HandleCommerceEvent::class);
        }

        if ($detector->hasAffiliates()) {
            foreach ([
                AfT\CommissionEarnedTrigger::class,
                AfT\CommissionReversedTrigger::class,
                AfT\PartnerAppliedTrigger::class,
                AfT\PartnerApprovedTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            $this->listenForSisterEvents(HandleCommerceEvent::AFFILIATE_TRIGGERS, HandleCommerceEvent::class);
        }

        if ($detector->hasOffers()) {
            foreach ([
                OfT\SeatPoolOpenedTrigger::class,
                OfT\SeatInvitedTrigger::class,
                OfT\SeatAcceptedTrigger::class,
                OfT\SeatRevokedTrigger::class,
                OfT\SeatPoolClosedTrigger::class,
                OfT\OfferSoldOutTrigger::class,
                OfT\CouponRedeemedTrigger::class,
                OfT\ShortLinkSwitchedTrigger::class,
            ] as $triggerClass) {
                $automations->registerBuiltIn($triggerClass::handle());
                $automations->trigger($triggerClass::handle(), $triggerClass);
            }

            $this->listenForSisterEvents(HandleCommerceEvent::OFFER_TRIGGERS, HandleCommerceEvent::class);
        }
    }

    /**
     * Subscribe a listener to the sister-addon event classes that actually exist.
     *
     * The `class_exists` check is the whole safety net for an optional
     * integration: a site without the sibling addon registers no listener at
     * all and behaves exactly as it did before this code existed. It used to be
     * written out at every call site, which is five copies of the one check
     * that must not be forgotten.
     *
     * @param  array<string, string>  $map  event class-string => trigger handle
     * @param  class-string  $listener
     */
    protected function listenForSisterEvents(array $map, string $listener): void
    {
        foreach (array_keys($map) as $eventClass) {
            if (class_exists($eventClass)) {
                Event::listen($eventClass, $listener);
            }
        }
    }

    /**
     * Register event listeners for the built-in Statamic triggers.
     *
     * Event class names are referenced as strings so the package keeps
     * working even when a particular Statamic version does not ship a
     * given event class. The list below is verified against Statamic
     * v5/v6 (https://statamic.dev/extending/events).
     *
     * Deliberately NOT wired (Task 3, broader event coverage):
     * - entry_unpublished: Statamic ships no EntryUnpublished event (verified
     *   against vendor/statamic/cms/src/Events/ — only EntryCreated/Saving/
     *   Saved/Deleting/Deleted exist). Unpublishing an entry fires EntrySaved
     *   like any other save, same as the existing entry_published semantics.
     * - submission_created: SubmissionCreated exists, but it wraps the same
     *   `submission` payload as FormSubmitted and both already map to the
     *   same HandleFormSubmitted listener / form_submitted trigger handle
     *   above — a separate trigger would just be a duplicate.
     */
    protected function registerEventListeners(): void
    {
        $listeners = [
            // Form submissions — Statamic v5 emits SubmissionCreated;
            // older versions used FormSubmitted. We listen to both.
            'Statamic\\Events\\SubmissionCreated' => HandleFormSubmitted::class,
            'Statamic\\Events\\FormSubmitted' => HandleFormSubmitted::class,
            // Entry publish trigger. Statamic ships no EntryPublished
            // event — publishing an entry fires EntrySaved. The listener
            // gates on $entry->published(), so entry_published fires only
            // for saves of published entries (same semantics as Webhook
            // Manager's entry.published trigger). Plain draft saves only
            // fire the generic entry_saved trigger below.
            'Statamic\\Events\\EntrySaved' => HandleEntryPublished::class,
        ];

        foreach ($listeners as $event => $listener) {
            if (class_exists($event)) {
                Event::listen($event, $listener);
            }
        }

        // Generic, registry-driven triggers — one closure per Statamic event
        // mapped to a trigger handle. The TriggerDispatcher finds matching
        // enabled automations, checks matches() and dispatches the run.
        $dispatched = [
            'Statamic\\Events\\EntrySaved' => 'entry_saved',
            'Statamic\\Events\\EntryCreated' => 'entry_created',
            'Statamic\\Events\\EntrySaving' => 'entry_saving',
            'Statamic\\Events\\EntryDeleted' => 'entry_deleted',
            'Statamic\\Events\\TermSaved' => 'term_saved',
            'Statamic\\Events\\TermDeleted' => 'term_deleted',
            'Statamic\\Events\\UserRegistered' => 'user_registered',
            'Statamic\\Events\\UserSaved' => 'user_saved',
            'Statamic\\Events\\UserDeleted' => 'user_deleted',
            'Statamic\\Events\\AssetUploaded' => 'asset_uploaded',
            'Statamic\\Events\\AssetSaved' => 'asset_saved',
            'Statamic\\Events\\AssetDeleted' => 'asset_deleted',
            'Statamic\\Events\\GlobalSetSaved' => 'global_set_saved',
            'Statamic\\Events\\NavSaved' => 'nav_saved',
        ];

        foreach ($dispatched as $event => $triggerHandle) {
            if (class_exists($event)) {
                Event::listen($event, function ($e) use ($triggerHandle) {
                    $this->app->make(TriggerDispatcher::class)
                        ->dispatch($triggerHandle, $e);
                });
            }
        }

        // Webhook Manager inbound bridge — listen to the configured inbound
        // event class and fan it into the webhook_received trigger.
        $inboundEvent = config('automations.integrations.webhook_manager.inbound_event');
        if (is_string($inboundEvent) && $inboundEvent !== '' && class_exists($inboundEvent)) {
            Event::listen($inboundEvent, function ($e) {
                $this->app->make(TriggerDispatcher::class)
                    ->dispatch('webhook_received', $e);
            });
        }

        // Webhook Manager outbound-failure bridge — same shape as the inbound
        // one. Without it the `webhook_manager.outbound_failed` trigger (and
        // the "Webhook Failure Alert" template built on it) is selectable in
        // the CP but never fires.
        $failedEvent = config('automations.integrations.webhook_manager.outbound_failed_event');
        if (is_string($failedEvent) && $failedEvent !== '' && class_exists($failedEvent)) {
            Event::listen($failedEvent, function ($e) {
                $this->app->make(TriggerDispatcher::class)
                    ->dispatch(WebhookDeliveryFailedTrigger::handle(), $e);
            });
        }
    }

    /**
     * Register Statamic permissions.
     */
    protected function registerPermissions(): void
    {
        if (! class_exists(Permission::class)) {
            return;
        }

        // Labels go through the addon's own namespaced dictionary, not raw
        // English and not the shared JSON file. The nav directly below has
        // always been translated; these nine rows were the one place a German
        // CP still showed English.
        Permission::group('automations', __('statamic-automations::automations.permissions.group'), function () {
            Permission::register('view automations')->label(__('statamic-automations::automations.permissions.view'));
            Permission::register('create automations')->label(__('statamic-automations::automations.permissions.create'));
            Permission::register('edit automations')->label(__('statamic-automations::automations.permissions.edit'));
            Permission::register('delete automations')->label(__('statamic-automations::automations.permissions.delete'));
            Permission::register('enable automations')->label(__('statamic-automations::automations.permissions.enable'));
            Permission::register('run automation tests')->label(__('statamic-automations::automations.permissions.test'));
            Permission::register('view automation runs')->label(__('statamic-automations::automations.permissions.view_runs'));
            Permission::register('retry automation runs')->label(__('statamic-automations::automations.permissions.retry_runs'));
            Permission::register('manage automation settings')->label(__('statamic-automations::automations.permissions.settings'));
            Permission::register('manage automation connections')->label(__('statamic-automations::automations.permissions.connections'));
        });
    }

    /**
     * Register the CP navigation entry.
     */
    protected function registerNavigation(): void
    {
        if (! class_exists(Nav::class)) {
            return;
        }

        Nav::extend(function ($nav) {
            $children = [
                $nav->item(__('Dashboard'))->route('statamic-automations.dashboard'),
                $nav->item(__('Automations'))->route('statamic-automations.automations.index'),
                $nav->item(__('Runs'))->route('statamic-automations.runs.index'),
            ];

            // `Mail rules`, not `Rules`: a bare CP word here would replace that
            // string for statamic/cms too. Same reason as `Automation
            // templates` below.
            //
            // Listed only while at least one automation actually is a rule. The
            // screen edits the automations that are one trigger and one mail;
            // where there are none, it is an empty page whose only link goes to
            // the canvas — so it read as a menu entry that does nothing but
            // redirect, and Adrian reported it as exactly that. It returns by
            // itself the moment a rule-shaped automation exists.
            if ($this->hasMailRules()) {
                $children[] = $nav->item(__('Mail rules'))->route('statamic-automations.rules.index');
            }

            $nav->create(__('Automations'))
                // Der Schluessel, nicht die Uebersetzung. Statamic lokalisiert
                // seine eigenen Abschnitte (`Content`, `Fields`, `Tools`,
                // `Users`) selbst; wer `__('Tools')` uebergibt, schickt im
                // deutschen CP den Schluessel „Werkzeuge" — und weil das ein
                // anderer Schluessel ist als „Tools", stand die Seitenleiste
                // mit ZWEI Abschnitten namens „Werkzeuge" untereinander da.
                // Teil von Adrians Befund F36 vom 03.09.2026.
                ->section('Tools')
                ->route('statamic-automations.automations.index')
                ->icon('workflow')
                ->can('view automations')
                ->children([
                    ...$children,
                    $nav->item(__('Audit log'))->route('statamic-automations.audit'),
                    // `Automation templates`, not `Templates`: JSON string
                    // translations from every package merge into one Control
                    // Panel dictionary, so a key here replaces that string for
                    // statamic/cms too. `Templates` is Statamic's own word for
                    // Antlers views; ours is a different thing and needs a
                    // source string of its own rather than a translation that
                    // overrules the core's. See tests/Unit/TranslationKeyOwnershipTest.
                    $nav->item(__('Automation templates'))->route('statamic-automations.templates.index'),
                    $nav->item(__('Import'))->route('statamic-automations.import'),
                    // Credentials live behind this screen, so it has a
                    // permission of its own rather than `view automations`.
                    $nav->item(__('Connections'))
                        ->route('statamic-automations.connections.index')
                        ->can('manage automation connections'),
                    // No `Settings` item any more. The screen moved into
                    // brand-context, which builds its own entry under the
                    // Control Panel's `Settings` section — where Statamic core
                    // puts settings — and only for operators who may manage at
                    // least one section. An item here would point at
                    // `statamic-automations.settings`, which is now nothing but
                    // a redirect to that page, and this addon has already had
                    // that reported as a defect: see the `Mail rules` note a few
                    // lines up, where a menu entry that only redirected read to
                    // Adrian as exactly that. The route stays for bookmarks;
                    // the menu does not carry it.
                ]);
        });
    }

    /** Is any automation shaped like a rule? See {@see MailRules}. */
    protected function hasMailRules(): bool
    {
        return $this->app->make(MailRules::class)->any();
    }
}
