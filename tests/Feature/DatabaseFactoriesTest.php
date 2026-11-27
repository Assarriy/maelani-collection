<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseFactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_model_factories_can_create_valid_records(): void
    {
        $category = Category::factory()->create();
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $product = Product::factory()->create();
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        $productVariant = ProductVariant::factory()->create();
        $this->assertDatabaseHas('product_variants', ['id' => $productVariant->id]);

        $productImage = ProductImage::factory()->create();
        $this->assertDatabaseHas('product_images', ['id' => $productImage->id]);

        $user = User::factory()->create();
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $order = Order::factory()->create();
        $this->assertDatabaseHas('orders', ['id' => $order->id]);

        $orderItem = OrderItem::factory()->create();
        $this->assertDatabaseHas('order_items', ['id' => $orderItem->id]);

        $cartItem = CartItem::factory()->create();
        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id]);

        $setting = Setting::factory()->create();
        $this->assertDatabaseHas('settings', ['id' => $setting->id]);
    }
}
