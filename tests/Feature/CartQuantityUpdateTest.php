<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartQuantityUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_quantity_can_be_updated_asynchronously_and_returns_updated_subtotal(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);
        $product = Product::factory()->create(['base_price' => 125000]);
        $cartItem = CartItem::factory()->for($customer)->for($product)->create(['quantity' => 2]);

        $response = $this->actingAs($customer)
            ->patchJson(route('cart.update', $cartItem), ['quantity' => 4]);

        $response->assertOk()
            ->assertJsonPath('message', 'Jumlah pesanan berhasil diperbarui.')
            ->assertJsonPath('quantity', 4)
            ->assertJsonPath('subtotal', 500000);

        $this->assertDatabaseHas('cart_items', [
            'id' => $cartItem->id,
            'quantity' => 4,
        ]);
    }

    public function test_cart_page_uses_ajax_controls_for_quantity_changes(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);
        $cartItem = CartItem::factory()->for($customer)->create();

        $response = $this->actingAs($customer)->get(route('cart.index'));

        $response->assertOk()
            ->assertSee('data-quantity-form', false)
            ->assertSee('data-quantity-step="-1"', false)
            ->assertSee('data-quantity-step="1"', false)
            ->assertSee('type="submit" name="quantity"', false)
            ->assertSee('data-quantity-value', false)
            ->assertSee(route('cart.update', $cartItem), false)
            ->assertSee('Accept: \'application/json\'', false);
    }

    public function test_non_ajax_quantity_update_keeps_existing_redirect_behavior(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_MITRA]);
        $cartItem = CartItem::factory()->for($customer)->create(['quantity' => 2]);

        $response = $this->actingAs($customer)
            ->patch(route('cart.update', $cartItem), ['quantity' => 3]);

        $response->assertRedirect(route('cart.index'))
            ->assertSessionHas('success', 'Jumlah pesanan berhasil diperbarui.');

        $this->assertDatabaseHas('cart_items', [
            'id' => $cartItem->id,
            'quantity' => 3,
        ]);
    }
}
