<?php

use App\Http\Controllers\Admin;
use App\Http\Middleware\AdminAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\LoginController::class, 'show'])->name('login');
    Route::post('login', [Admin\LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::post('logout', [Admin\LoginController::class, 'logout'])->name('logout');

    Route::middleware(AdminAccess::class)->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::post('orders/bulk-status', [Admin\OrderController::class, 'bulkStatus'])->name('orders.bulk-status');
        Route::post('orders/bulk-assign', [Admin\OrderController::class, 'bulkAssign'])->name('orders.bulk-assign');
        Route::post('orders/bulk-block', [Admin\BlockController::class, 'bulkBlock'])->name('orders.bulk-block');
        Route::post('orders/send-courier', [Admin\CourierController::class, 'send'])->middleware('throttle:20,1')->name('orders.send-courier');
        Route::get('orders/fraud-check', [Admin\CourierController::class, 'fraudCheck'])->middleware('throttle:30,1')->name('orders.fraud-check');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::delete('orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');
        Route::get('orders/{order}/comments', [Admin\OrderCommentController::class, 'index'])->name('orders.comments.index');
        Route::post('orders/{order}/comments', [Admin\OrderCommentController::class, 'store'])->middleware('throttle:60,1')->name('orders.comments.store');

        Route::get('incomplete-orders', [Admin\IncompleteOrderController::class, 'index'])->name('incomplete.index');
        Route::post('incomplete-orders/bulk-destroy', [Admin\IncompleteOrderController::class, 'bulkDestroy'])->name('incomplete.bulk-destroy');
        Route::post('incomplete-orders/bulk-convert', [Admin\IncompleteOrderController::class, 'bulkConvert'])->name('incomplete.bulk-convert');
        Route::post('incomplete-orders/{incomplete}/convert', [Admin\IncompleteOrderController::class, 'convert'])->name('incomplete.convert');
        Route::delete('incomplete-orders/{incomplete}', [Admin\IncompleteOrderController::class, 'destroy'])->name('incomplete.destroy');

        Route::get('call-center', [Admin\CallCenterController::class, 'index'])->name('call-center.index');
        Route::post('call-center/assign', [Admin\CallCenterController::class, 'assign'])->name('call-center.assign');
        Route::post('call-center/unassign', [Admin\CallCenterController::class, 'unassign'])->name('call-center.unassign');

        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::delete('products/{product}/images/{image}', [Admin\ProductController::class, 'destroyImage'])->scopeBindings()->name('products.images.destroy');
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('brands', Admin\BrandController::class)->except('show');
        Route::resource('banners', Admin\BannerController::class)->except('show');
        Route::resource('coupons', Admin\CouponController::class)->except('show');

        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::post('reviews/{review}/toggle', [Admin\ReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::resource('landing-pages', Admin\LandingPageController::class)->except('show')->names('landing')->parameters(['landing-pages' => 'landing']);
        Route::post('editor/upload', [Admin\EditorController::class, 'upload'])->middleware('throttle:30,1')->name('editor.upload');

        Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
        Route::post('customers/{customer}/toggle', [Admin\CustomerController::class, 'toggle'])->name('customers.toggle');
        Route::get('product-customers', [Admin\ProductCustomerController::class, 'index'])->name('product-customers.index');
        Route::get('product-customers/export', [Admin\ProductCustomerController::class, 'export'])->name('product-customers.export');

        Route::resource('users', Admin\UserController::class)->except('show');
        Route::resource('roles', Admin\RoleController::class)->except('show');

        Route::get('ip-block', [Admin\BlockController::class, 'index'])->name('blocks.index');
        Route::post('ip-block', [Admin\BlockController::class, 'store'])->name('blocks.store');
        Route::delete('ip-block/{block}', [Admin\BlockController::class, 'destroy'])->name('blocks.destroy');

        Route::resource('pages', Admin\PageController::class)->except('show');

        Route::get('settings/{section?}', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::post('settings/{section}', [Admin\SettingController::class, 'update'])->name('settings.update');

        Route::get('reports', Admin\ReportController::class)->name('reports');
    });
});
