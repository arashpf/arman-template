<?php
namespace App\Http\Middleware;

use App\Support\GrowthModules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Same contract as EnsureModuleEnabled ("module:blog") for the v5 growth
 * modules, usable by class name until the coordinator registers an alias:
 *   ->middleware(EnsureGrowthModule::class.':courses')
 */
class EnsureGrowthModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless(GrowthModules::enabled($module), 404);
        return $next($request);
    }
}
