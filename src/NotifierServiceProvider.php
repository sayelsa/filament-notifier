<?php

namespace Usamamuneerchaudhary\Notifier;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Usamamuneerchaudhary\Notifier\Commands\CleanupAnalyticsCommand;
use Usamamuneerchaudhary\Notifier\Commands\NotifierInstallCommand;
use Usamamuneerchaudhary\Notifier\Commands\NotifierMigrateCommand;
use Usamamuneerchaudhary\Notifier\Commands\NotifierPublishCommand;
use Usamamuneerchaudhary\Notifier\Commands\NotifierSeedCommand;
use Usamamuneerchaudhary\Notifier\Commands\SendTestNotificationCommand;
use Usamamuneerchaudhary\Notifier\Http\Controllers\NotificationPreferenceController;
use Usamamuneerchaudhary\Notifier\Http\Controllers\NotificationTrackingController;
use Usamamuneerchaudhary\Notifier\Models\Notification;
use Usamamuneerchaudhary\Notifier\Models\NotificationChannel;
use Usamamuneerchaudhary\Notifier\Models\NotificationPreference;
use Usamamuneerchaudhary\Notifier\Models\NotificationTemplate;
use Usamamuneerchaudhary\Notifier\Services\AnalyticsService;
use Usamamuneerchaudhary\Notifier\Services\ChannelDriverFactory;
use Usamamuneerchaudhary\Notifier\Services\EventService;
use Usamamuneerchaudhary\Notifier\Services\NotificationRepository;
use Usamamuneerchaudhary\Notifier\Services\NotifierManager;
use Usamamuneerchaudhary\Notifier\Services\PreferenceService;
use Usamamuneerchaudhary\Notifier\Services\TenantService;
use Usamamuneerchaudhary\Notifier\Services\UrlTrackingService;
use Usamamuneerchaudhary\Notifier\Services\ChannelService;
use Usamamuneerchaudhary\Notifier\Policies\NotificationChannelPolicy;
use Usamamuneerchaudhary\Notifier\Policies\NotificationPolicy;
use Usamamuneerchaudhary\Notifier\Policies\NotificationTemplatePolicy;
use Illuminate\Support\Facades\Gate;

class NotifierServiceProvider extends PackageServiceProvider
{
    public static string $name = 'notifier';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->discoversMigrations()
            ->hasCommands([
                NotifierInstallCommand::class,
                NotifierPublishCommand::class,
                NotifierMigrateCommand::class,
                NotifierSeedCommand::class,
                SendTestNotificationCommand::class,
                CleanupAnalyticsCommand::class,
            ])
            ->hasTranslations();
    }

    public function packageRegistered(): void
    {
        // Register TenantService first as other services may depend on it
        $this->app->singleton(TenantService::class);
        
        // Register EventService for config-based events
        $this->app->singleton(EventService::class);

        $this->app->singleton('notifier', function () {
            return new NotifierManager();
        });

        $this->app->bind('notifier.channel', NotificationChannel::class);
        $this->app->bind('notifier.template', NotificationTemplate::class);
        $this->app->bind('notifier.preference', NotificationPreference::class);
        $this->app->bind('notifier.notification', Notification::class);

        $this->app->singleton(PreferenceService::class);
        $this->app->singleton(AnalyticsService::class);
        $this->app->singleton(UrlTrackingService::class);
        $this->app->singleton(NotificationRepository::class);
    }

    public function packageBooted(): void
    {
        Gate::policy(NotificationChannel::class, NotificationChannelPolicy::class);
        Gate::policy(NotificationTemplate::class, NotificationTemplatePolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'notifier');

        $this->registerChannelsFromDatabase();
        $this->registerApiRoutes();
        $this->registerTrackingRoutes();
    }

    /**
     * Register API routes for user preferences
     */
    protected function registerApiRoutes(): void
    {
        Route::prefix('api/notifier/preferences')->group(function () {
            Route::get('/', [NotificationPreferenceController::class, 'index']);
            Route::get('/available', [NotificationPreferenceController::class, 'available']);
            Route::get('/{eventKey}', [NotificationPreferenceController::class, 'show']);
            Route::put('/{eventKey}', [NotificationPreferenceController::class, 'update']);
        });
    }

    /**
     * Register tracking routes for analytics ---- public routes
     */
    protected function registerTrackingRoutes(): void
    {
        Route::prefix('notifier/track')->group(function () {
            Route::get('/open/{token}', [NotificationTrackingController::class, 'trackOpen']);
            Route::get('/click/{token}', [NotificationTrackingController::class, 'trackClick']);
        });
    }

    protected function registerChannelsFromDatabase(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('notifier_channels')) {
                return;
            }

            $notifier = $this->app->make('notifier');

            // During boot, we register all active channels globally
            // The tenant scoping happens when channels are used at runtime
            $enabledTypes = app(ChannelService::class)->getEnabledTypeKeys();
            
            $channels = \Usamamuneerchaudhary\Notifier\Models\NotificationChannel::withoutGlobalScope('tenant')
                ->where('is_active', true)
                ->whereIn('type', $enabledTypes)
                ->get();

            $driverFactory = new ChannelDriverFactory();
            foreach ($channels as $channel) {
                $driver = $driverFactory->create($channel->type);
                if ($driver) {
                    $notifier->registerChannel($channel->type, $driver);
                }
            }
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            // Silently fail
        }
    }

}
