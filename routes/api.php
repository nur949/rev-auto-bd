<?php

use App\Http\Controllers\Api\V1;
use App\Http\Controllers\Api\V1\Admin;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('home', V1\HomeController::class)->name('home');
    Route::get('categories', [V1\CategoryController::class, 'index'])->name('categories.index');
    Route::get('categories/{category:slug}', [V1\CategoryController::class, 'show'])->name('categories.show');
    Route::get('brands', [V1\BrandController::class, 'index'])->name('brands.index');
    Route::get('brands/{brand:slug}', [V1\BrandController::class, 'show'])->name('brands.show');
    Route::get('search/suggest', [V1\SearchController::class, 'suggest'])->middleware('throttle:120,1')->name('search.suggest');
    Route::get('search/popular', [V1\SearchController::class, 'popular'])->name('search.popular');
    Route::get('products', [V1\ProductController::class, 'index'])->name('products.index');
    Route::get('products/{product:slug}', [V1\ProductController::class, 'show'])->name('products.show');
    Route::get('products/{product:slug}/reviews', [V1\ReviewController::class, 'index'])->name('products.reviews.index');

    Route::post('orders', [V1\OrderController::class, 'store'])->middleware('throttle:20,1')->name('orders.store');
    Route::get('orders/track', [V1\OrderController::class, 'track'])->middleware('throttle:30,1')->name('orders.track');
    Route::post('coupons/check', [V1\OrderController::class, 'coupon'])->middleware('throttle:20,1')->name('coupons.check');
    Route::post('checkout/draft', V1\CheckoutDraftController::class)->middleware('throttle:30,1')->name('checkout.draft');
    Route::get('pages/{slug}', [V1\PageController::class, 'show'])->where('slug', '[A-Za-z0-9-]+')->name('pages.show');
    Route::get('landing/{slug}', [V1\PageController::class, 'landing'])->where('slug', '[A-Za-z0-9-]+')->middleware('throttle:60,1')->name('landing.show');

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('auth/register', [V1\AuthController::class, 'register'])->name('auth.register');
        Route::post('auth/login', [V1\AuthController::class, 'login'])->name('auth.login');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [V1\AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');

        Route::put('account', [V1\AccountController::class, 'update'])->name('account.update');
        Route::get('account/orders', [V1\AccountController::class, 'orders'])->name('account.orders');
        Route::get('account/orders/{order}', [V1\AccountController::class, 'order'])->name('account.order');

        Route::get('wishlist', [V1\WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('wishlist/{product}', [V1\WishlistController::class, 'toggle'])->name('wishlist.toggle');

        Route::post('products/{product:slug}/reviews', [V1\ReviewController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('products.reviews.store');

        Route::prefix('admin')->name('admin.')->middleware(EnsureUserIsAdmin::class)->group(function () {
            Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');
            Route::apiResource('products', Admin\ProductController::class);
            Route::apiResource('categories', Admin\CategoryController::class)->except('show');
            Route::apiResource('brands', Admin\BrandController::class)->except('show');
            Route::apiResource('banners', Admin\BannerController::class)->except('show');
            Route::apiResource('reviews', Admin\ReviewController::class)->only(['index', 'update', 'destroy']);
            Route::apiResource('orders', Admin\OrderController::class)->only(['index', 'show', 'update']);
            Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        });
    });
});
