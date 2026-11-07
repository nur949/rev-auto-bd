<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAccess
{
    /**
     * Route name admin.{section}.* maps to a permission module. Super admins pass every check.
     *
     * @var array<string, string>
     */
    private const SECTIONS = [
        'dashboard' => 'dashboard',
        'orders' => 'orders',
        'incomplete' => 'incomplete',
        'call-center' => 'callcenter',
        'products' => 'products',
        'categories' => 'categories',
        'brands' => 'brands',
        'reviews' => 'reviews',
        'landing' => 'landing',
        'banners' => 'banners',
        'coupons' => 'coupons',
        'customers' => 'customers',
        'product-customers' => 'customers',
        'reports' => 'reports',
        'users' => 'users',
        'roles' => 'users',
        'settings' => 'settings',
        'pages' => 'settings',
        'blocks' => 'settings',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->canAccessAdmin()) {
            return redirect()->guest(route('admin.login'));
        }

        $user->loadMissing('role.permissions');

        $section = self::SECTIONS[explode('.', (string) $request->route()?->getName())[1] ?? ''] ?? null;

        if ($section && ! $user->canSection($section)) {
            if ($section === 'dashboard' && $home = self::firstAllowedRoute($user)) {
                return redirect()->route($home);
            }

            abort(403, 'Your role does not include this section.');
        }

        return $next($request);
    }

    /**
     * Where staff without dashboard access land after login.
     */
    public static function firstAllowedRoute(User $user): ?string
    {
        $routes = [
            'dashboard' => 'admin.dashboard',
            'orders' => 'admin.orders.index',
            'callcenter' => 'admin.call-center.index',
            'incomplete' => 'admin.incomplete.index',
            'products' => 'admin.products.index',
            'customers' => 'admin.customers.index',
            'reports' => 'admin.reports',
            'settings' => 'admin.settings',
        ];

        foreach ($routes as $module => $route) {
            if ($user->canSection($module)) {
                return $route;
            }
        }

        return null;
    }
}
