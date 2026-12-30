<?php

namespace App\Providers;

use App\Classes\Scribe\FluentInterface;
use App\Helpers\Setting;
use App\Models\User;
use App\Support\Scramble\CaseNormalizedRouteProvider;
use App\Support\Scramble\ControllerMetadataResolver;
use App\Support\Scramble\Extensions\MethodAwareFormRequestParametersExtractor;
use Dedoc\Scramble\Configuration\ParametersExtractors;
use Dedoc\Scramble\Contracts\RouteProvider as RouteProviderContract;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\JsonApiResourceParametersExtractor;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\PathParametersExtractor;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\ValidateCallParametersExtractor;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Storage;
use Knuckles\Camel\Extraction\ExtractedEndpointData;
use Knuckles\Scribe\Scribe;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        # Scribe config
        $this->app->singleton('scribe_fluent', FluentInterface::class);
        Scribe::normalizeEndpointUrlUsing(fn ($url) => $url);
        Scribe::beforeResponseCall(function (Request $request, ExtractedEndpointData $endpointData) {
            $apiKey = json_decode(Storage::disk('local')->get('api_key.json'), true);
            $request->headers->set("Api-Key", $apiKey['api_key']);
        });

        # Telescope
        if ($this->app->isProduction()) {
            if (config('global.TELESCOPE_PRODUCTION', false)) {
                $this->registerTelescope();
            }
        } else {
            $this->registerTelescope();
        }

        Paginator::useBootstrap();
        Schema::defaultStringLength(191);
        //date_default_timezone_set(Config::get('app.timezone', 'Africa/Cairo'));

        # Enforce Morph Modela
        $modelFiles = Storage::disk('app')->files('Models');
        foreach ($modelFiles as $modelFile) {
            $model = str_replace('.php', '', $modelFile);
            $model = str_replace('Models/', '', $model);
            $modelClass = 'App\\Models\\' . str_replace('/', '\\', $model);
            Relation::enforceMorphMap([
                "$model" => "$modelClass"
            ]);
        }

        /**
         * Paginate a standard Laravel Collection.
         *
         * @param int $perPage
         * @param int $total
         * @param int $page
         * @param string $pageName
         * @return array
         */
        Collection::macro('customPaginate', function ($perPage, $total = null, $page = null, $pageName = 'page') {
            $page = $page ?: LengthAwarePaginator::resolveCurrentPage($pageName);
            return new LengthAwarePaginator(
                $this->forPage($page, $perPage),
                $total ?: $this->count(),
                $perPage,
                $page,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => $pageName,
                ]
            );
        });

        # setting helper class
        $this->app->singleton('setting', Setting::class);

        RateLimiter::for('otp-verify', function (Request $request) {
            $key = strtolower((string) $request->input('email')) . '|' . $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        $this->configureScramble();
    }

    private function configureScramble(): void
    {
        $this->app->bind(RouteProviderContract::class, CaseNormalizedRouteProvider::class);

        ControllerMetadataResolver::registerResourceModelMappings();

        Gate::define('viewApiDocs', function (?User $user = null): bool {
            return app()->environment(['local', 'testing'])
                || (bool) config('app.debug', false)
                || (bool) config('scramble.public', false);
        });

        Scramble::configure()->withParametersExtractors(function (ParametersExtractors $extractors): void {
            $extractors->use([
                PathParametersExtractor::class,
                MethodAwareFormRequestParametersExtractor::class,
                ValidateCallParametersExtractor::class,
                JsonApiResourceParametersExtractor::class,
            ]);
        });

        Scramble::resolveTagsUsing(function (RouteInfo $routeInfo, Operation $operation): array {
            $uri = ltrim($routeInfo->route->uri(), '/');

            if (Str::startsWith($uri, 'api/v1/')) {
                $path = Str::after($uri, 'api/v1/');

                $group = match (true) {
                    Str::startsWith($path, 'auth/') => '01. Auth',
                    Str::startsWith($path, 'broker/') => '02. Broker',
                    Str::startsWith($path, 'owner/') => '03. Owner',
                    Str::startsWith($path, 'company/employees') => '05. Company Employees',
                    Str::startsWith($path, 'company/commission-plans') => '06. Company Commission Plans',
                    Str::startsWith($path, 'company/') => '04. Company',
                    Str::startsWith($path, 'properties') => '07. Properties',
                    Str::startsWith($path, 'saved-properties') => '08. Saved Properties',
                    Str::startsWith($path, 'cities'),
                    Str::startsWith($path, 'locations'),
                    Str::startsWith($path, 'compounds') => '09. Lookups (Cities, Locations, Compounds)',
                    Str::startsWith($path, 'amenities') => '10. Amenities',
                    Str::startsWith($path, 'faqs') => '11. FAQs',
                    Str::startsWith($path, 'privacy-policy') => '12. Privacy Policy',
                    Str::startsWith($path, 'items') => '13. Items',
                    Str::startsWith($path, 'orders'), Str::startsWith($path, 'payment-methods') => '14. Orders & Checkout',
                    Str::startsWith($path, 'webhooks/') => '15. Webhooks',
                    default => $routeInfo->isClassBased()
                        ? Str::of(class_basename($routeInfo->className()))
                            ->replaceLast('Controller', '')
                            ->headline()
                            ->toString()
                        : 'General',
                };

                return ["API v1 / {$group}"];
            }

            if (Str::startsWith($uri, 'client-api/v1/')) {
                $path = Str::after($uri, 'client-api/v1/');

                $group = match (true) {
                    Str::startsWith($path, 'auth/broker/') => 'Broker',
                    Str::startsWith($path, 'auth/company/'),
                    Str::startsWith($path, 'auth/employee/'),
                    Str::startsWith($path, 'company/') => 'Company',
                    Str::startsWith($path, 'auth/') => 'Auth',
                    default => $routeInfo->isClassBased()
                        ? Str::of(class_basename($routeInfo->className()))
                            ->replaceLast('Controller', '')
                            ->headline()
                            ->toString()
                        : 'General',
                };

                return ["Client / {$group}"];
            }

            $area = match (true) {
                Str::startsWith($uri, 'dashboard-api/v1') => 'Dashboard',
                default => 'API',
            };

            $module = $routeInfo->isClassBased()
                ? Str::of(class_basename($routeInfo->className()))
                    ->replaceLast('Controller', '')
                    ->headline()
                    ->toString()
                : 'General';

            return ["{$area} / {$module}"];
        });
    }

    private function registerTelescope(): void
    {
        $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
        $this->app->register(TelescopeServiceProvider::class);
    }
}
