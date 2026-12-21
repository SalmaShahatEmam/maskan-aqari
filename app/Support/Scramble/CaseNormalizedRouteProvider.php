<?php

namespace App\Support\Scramble;

use Dedoc\Scramble\GeneratorConfig;
use Dedoc\Scramble\Support\RouteProviders\RouteProvider;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use ReflectionMethod;

/**
 * Ensures Scramble inspects routes using the controller method's canonical PHP casing
 * (e.g. when a route references `@resetPassword` while the method is declared `resetpassword`).
 */
class CaseNormalizedRouteProvider extends RouteProvider
{
    /**
     * @return Collection<int, Route>
     */
    public function get(GeneratorConfig $config): Collection
    {
        return parent::get($config)->map(function (Route $route): Route {
            $uses = $route->getAction('uses');
            if (! is_string($uses) || ! str_contains($uses, '@')) {
                return $route;
            }

            [$controller, $method] = explode('@', $uses, 2);
            if (! method_exists($controller, $method)) {
                return $route;
            }

            $canonicalMethod = (new ReflectionMethod($controller, $method))->getName();
            if ($canonicalMethod === $method) {
                return $route;
            }

            $clonedRoute = clone $route;
            $action = $clonedRoute->getAction();
            $action['uses'] = "{$controller}@{$canonicalMethod}";
            $action['controller'] = "{$controller}@{$canonicalMethod}";
            $clonedRoute->setAction($action);

            return $clonedRoute;
        });
    }
}
