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
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('content')->nullable();
            $table->boolean('show_in_footer')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('product');
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('headline');
            $table->string('sub_headline')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->longText('content')->nullable();
            $table->text('features')->nullable();
            $table->unsignedInteger('offer_price')->nullable();
            $table->string('cta_text')->nullable();
            $table->unsignedBigInteger('goal_amount')->nullable();
            $table->unsignedBigInteger('raised_amount')->default(0);
            $table->string('preset_amounts')->nullable();
            $table->unsignedInteger('donor_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('views')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_pages');
        Schema::dropIfExists('pages');
    }
};
