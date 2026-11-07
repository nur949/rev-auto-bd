<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'module'])]
class Permission extends Model
{
    /**
     * Admin sections a role can be given. Each maps to the second segment of the admin route names.
     *
     * @var array<string, string>
     */
    public const MODULES = [
        'dashboard' => 'Dashboard',
        'orders' => 'Orders',
        'incomplete' => 'Incomplete orders',
        'callcenter' => 'Call center',
        'products' => 'Products',
        'categories' => 'Categories',
        'brands' => 'Brands',
        'reviews' => 'Reviews',
        'landing' => 'Landing pages',
        'banners' => 'Banners',
        'coupons' => 'Coupons',
        'customers' => 'Customers',
        'reports' => 'Reports',
        'users' => 'Staff and roles',
        'settings' => 'Settings',
    ];

    /**
     * Actions checked inside a section, on top of section access.
     *
     * @var array<string, string>
     */
    public const ACTIONS = [
        'orders-status-change' => 'orders',
        'orders-invoice-print' => 'orders',
        'orders-delete' => 'orders',
        'callcenter-assign' => 'callcenter',
    ];

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
