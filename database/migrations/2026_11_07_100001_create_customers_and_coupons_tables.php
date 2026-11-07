<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->unique();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('district', 60)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('type', 10)->default('fixed');
            $table->unsignedInteger('value');
            $table->unsignedInteger('min_order')->default(0);
            $table->date('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('discount')->default(0)->after('shipping_cost');
            $table->string('coupon_code', 40)->nullable()->after('discount');
            $table->string('ip', 45)->nullable()->after('payment_method');
            $table->string('device_id', 64)->nullable()->after('ip')->index();
            $table->foreignId('assigned_to')->nullable()->after('device_id')->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable()->after('assigned_to');
            $table->string('courier_name', 30)->nullable()->after('assigned_at');
            $table->string('consignment_id', 60)->nullable()->after('courier_name');
            $table->string('tracking_code', 60)->nullable()->after('consignment_id');
            $table->string('courier_status', 40)->nullable()->after('tracking_code');
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropConstrainedForeignId('customer_id');
            $table->dropIndex(['device_id']);
            $table->dropColumn(['discount', 'coupon_code', 'ip', 'device_id', 'assigned_at', 'courier_name', 'consignment_id', 'tracking_code', 'courier_status']);
        });

        Schema::dropIfExists('coupons');
        Schema::dropIfExists('customers');
    }
};
