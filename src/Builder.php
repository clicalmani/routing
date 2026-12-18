<?php
namespace Clicalmani\Routing;

use Clicalmani\Core\Support\Facades\Config;

/**
 * Builder Class
 * 
 * @package clicalmani/routing 
 * @author @clicalmani
 */
abstract class Builder
{
    /**
     * Create route
     * 
     * @param string $uri Route uri
     * @return \Clicalmani\Routing\Route 
     */
    abstract public function create(string $uri) : Route;

    /**
     * Check if route is already built.
     * 
     * @param \Clicalmani\Routing\Route $route
     * @return bool
     */
    public function isBuilt(Route $route) : bool
    {
        $count = 0;

        /** @var \Clicalmani\Routing\Route */
        foreach (Registry::getRoutesByVerb($route->verb) as $r) {
            if ($r->uri === $route->uri && $r->signature() === $route->signature()) $count++;
        }

        return $count > 1;
    }

    /**
     * Retrieve client route
     * 
     * @return \Clicalmani\Routing\Route
     */
    protected function getClientRoute() : Route
    {
        /**
         * Client route
         * 
         * @var \Clicalmani\Routing\Route
         */
        return $this->create( client_url() );
    }

    /**
     * Build the requested route.
     * 
     * @param string $uri Route uri
     * @return \Clicalmani\Routing\Parameter 
     */
    public static function build() : Route|null
    {
        /** @var string[] */
        $builders = Config::route('builders');
        $default_builder = Config::route('default_builder');
        
        /** @var \Clicalmani\Routing\Route */
        $route = (new $default_builder)->getRoute();
        
        if (!$route) {
            foreach ($builders as $builder) {
                /** @var \Clicalmani\Routing\BuilderInterface */
                $builder = new $builder;
                $route = $builder->getRoute();
                if (NULL !== $route) break;
            }
        }
        
        if (!$route && array_key_exists(404, Config::bootstrap('tps') ?? [])) {
            \App\Providers\RouteServiceProvider::fireStatusRedirect(404);
            die(app()->response);
        }
        
        /** @var callable(\Clicalmani\Routing\Route $route) : \Clicalmani\Routing\Route */
        if ($hook = $route?->beforeHook()) return $hook( $route );

        // Fire TPS
        \App\Providers\RouteServiceProvider::fireTPS($route);
        
        return $route;
    }
}
