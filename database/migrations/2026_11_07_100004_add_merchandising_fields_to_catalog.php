<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Product flags used by the admin's collections and home rows.
     *
     * @var list<string>
     */
    private const PRODUCT_FLAGS = [
        'is_hot_deal', 'is_flash_sale', 'is_new_arrival', 'is_best_seller', 'is_premium',
        'is_wholesale', 'is_imported', 'is_made_in_bd', 'is_gift_idea',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('icon', 40)->nullable()->after('image');
            $table->string('banner')->nullable()->after('icon');
            $table->boolean('is_featured')->default(false)->after('sort_order');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('subtitle')->nullable()->after('name');
            $table->string('badge', 30)->nullable()->after('subtitle');
            $table->string('video_url', 500)->nullable()->after('image');
            $table->json('colors')->nullable()->after('video_url');
            $table->json('sizes')->nullable()->after('colors');
            $table->unsignedBigInteger('views')->default(0)->after('is_active');

            foreach (self::PRODUCT_FLAGS as $flag) {
                $table->boolean($flag)->default(false)->after('is_featured');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['subtitle', 'badge', 'video_url', 'colors', 'sizes', 'views', ...self::PRODUCT_FLAGS]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['icon', 'banner', 'is_featured']);
        });
    }
};
