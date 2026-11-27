<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Models\CartItem;
use App\Models\Event;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuantityDiscountTest extends TestCase
{
    use RefreshDatabase;

    public static function quantityDiscountCases(): array
    {
        return [
            'one piece has no discount' => [1, 0, 100000],
            'five pieces receive the first discount' => [5, 10, 90000],
            'twenty pieces receive the second discount' => [20, 15, 85000],
        ];
    }

    #[DataProvider('quantityDiscountCases')]
    public function test_checkout_applies_discount_for_selected_quantity_regardless_of_account_role(
        int $quantity,
        int $discountPercentage,
        int $unitPrice,
    ): void {
        $customer = User::factory()->create([
            'role' => User::ROLE_AGEN,
            'phone' => '081234567890',
        ]);
        $product = Product::factory()->create(['base_price' => 100000]);
        $cartItem = CartItem::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);

        $response = $this->actingAs($customer)->post(route('cart.checkout'), [
            'items' => [$cartItem->id],
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
        ]);

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/', (string) $response->headers->get('Location'));

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'discount_percentage' => $discountPercentage,
            'discount_amount' => (100000 - $unitPrice) * $quantity,
            'total' => $unitPrice * $quantity,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'unit_price' => $unitPrice,
            'subtotal' => $unitPrice * $quantity,
        ]);
    }

    public function test_checkout_uses_only_selected_cart_items_to_determine_discount_tier(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'phone' => '081234567890',
        ]);
        $selectedItem = CartItem::factory()->create([
            'user_id' => $customer->id,
            'quantity' => 1,
        ]);
        CartItem::factory()->create([
            'user_id' => $customer->id,
            'quantity' => 19,
        ]);

        $response = $this->actingAs($customer)->post(route('cart.checkout'), [
            'items' => [$selectedItem->id],
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
        ]);

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/', (string) $response->headers->get('Location'));

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'discount_percentage' => 0,
            'subtotal' => (int) $selectedItem->product->base_price,
            'total' => (int) $selectedItem->product->base_price,
        ]);
    }

    public function test_quantity_discount_is_applied_after_public_event_price(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'phone' => '081234567890',
        ]);
        $product = Product::factory()->create(['base_price' => 100000]);
        $event = Event::factory()->create();
        $event->products()->attach($product->id, ['promo_price' => 80000]);
        $cartItem = CartItem::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $this->actingAs($customer)->post(route('cart.checkout'), [
            'items' => [$cartItem->id],
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'customer_address' => 'Jl. Melati No. 1, Bandung',
            'courier' => 'jnt',
        ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'subtotal' => 400000,
            'discount_percentage' => 10,
            'discount_amount' => 40000,
            'total' => 360000,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'original_unit_price' => 80000,
            'unit_price' => 72000,
            'subtotal' => 360000,
        ]);
    }

    public function test_admin_can_update_quantity_discount_tiers(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        Livewire::actingAs($admin)
            ->test(ManageSettings::class)
            ->set('data.quantity_discount_tier_1_min_quantity', '4')
            ->set('data.quantity_discount_tier_1_percentage', '8')
            ->set('data.quantity_discount_tier_2_min_quantity', '12')
            ->set('data.quantity_discount_tier_2_percentage', '18')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(8.0, Setting::getQuantityDiscountPercentage(4));
        $this->assertSame(18.0, Setting::getQuantityDiscountPercentage(12));
        $this->assertSame(0.0, Setting::getQuantityDiscountPercentage(3));
    }

    public function test_admin_cannot_save_overlapping_quantity_discount_tiers(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        Livewire::actingAs($admin)
            ->test(ManageSettings::class)
            ->set('data.quantity_discount_tier_1_min_quantity', '10')
            ->set('data.quantity_discount_tier_2_min_quantity', '10')
            ->call('save')
            ->assertHasErrors(['data.quantity_discount_tier_2_min_quantity']);

        $this->assertDatabaseMissing('settings', [
            'key' => 'quantity_discount_tier_1_min_quantity',
            'value' => '10',
        ]);
    }
}
