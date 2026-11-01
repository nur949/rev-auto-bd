<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewApiTest extends TestCase
{
    use RefreshDatabase;

    private function buyerOf(Product $product, OrderStatus $status = OrderStatus::Delivered): User
    {
        $user = User::factory()->create();
        $order = Order::factory()->for($user)->create(['status' => $status]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_image' => $product->image,
            'price' => $product->price,
            'quantity' => 1,
            'total' => $product->price,
        ]);

        return $user;
    }

    public function test_buyer_can_submit_a_review_that_waits_for_approval(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs($this->buyerOf($product));

        $this->postJson("/api/v1/products/{$product->slug}/reviews", [
            'rating' => 5,
            'body' => 'Fits my Axio well and the finish is solid.',
        ])->assertCreated();

        $this->assertDatabaseHas('reviews', ['product_id' => $product->id, 'is_approved' => false]);
        $this->getJson("/api/v1/products/{$product->slug}/reviews")->assertJsonCount(0, 'data');
    }

    public function test_customers_without_a_delivered_order_cannot_review(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs($this->buyerOf($product, OrderStatus::Shipped));

        $this->postJson("/api/v1/products/{$product->slug}/reviews", [
            'rating' => 4,
            'body' => 'Has not arrived yet but looks good.',
        ])->assertForbidden();
    }

    public function test_a_customer_can_review_a_product_only_once(): void
    {
        $product = Product::factory()->create();
        $user = $this->buyerOf($product);
        Review::factory()->for($product)->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/products/{$product->slug}/reviews", [
            'rating' => 3,
            'body' => 'Trying to post a second review here.',
        ])->assertUnprocessable();
    }

    public function test_guests_cannot_review(): void
    {
        $product = Product::factory()->create();

        $this->postJson("/api/v1/products/{$product->slug}/reviews", ['rating' => 5, 'body' => 'Guest review text'])
            ->assertUnauthorized();
    }

    public function test_product_detail_tells_a_buyer_they_can_review(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs($this->buyerOf($product));

        $this->getJson("/api/v1/products/{$product->slug}")->assertJsonPath('can_review', true);
    }

    public function test_approving_a_review_updates_the_product_rating(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();
        Review::factory()->for($product)->approved()->create(['rating' => 4]);
        $pending = Review::factory()->for($product)->create(['rating' => 5]);

        $this->patchJson("/api/v1/admin/reviews/{$pending->id}", ['is_approved' => true])->assertOk();

        $product->refresh();
        $this->assertSame(4.5, $product->rating);
        $this->assertSame(2, $product->reviews_count);
    }

    public function test_deleting_a_review_updates_the_product_rating(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();
        $review = Review::factory()->for($product)->approved()->create(['rating' => 2]);
        $product->refreshRating();

        $this->deleteJson("/api/v1/admin/reviews/{$review->id}")->assertOk();

        $this->assertSame(0, $product->fresh()->reviews_count);
    }

    public function test_public_reviews_show_only_the_first_name(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create(['name' => 'Rahim Uddin', 'email' => 'rahim@example.com']);
        Review::factory()->for($product)->for($user)->approved()->create();

        $this->getJson("/api/v1/products/{$product->slug}/reviews")
            ->assertJsonPath('data.0.author', 'Rahim')
            ->assertJsonMissingPath('data.0.author_email');
    }
}
