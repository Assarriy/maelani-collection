<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_page_can_be_rendered(): void
    {
        $response = $this->get(route('catalog.index'));

        $response->assertStatus(200);
    }

    public function test_catalog_filters_products_by_category(): void
    {
        $categoryA = Category::factory()->create(['name' => 'A', 'slug' => 'a']);
        $categoryB = Category::factory()->create(['name' => 'B', 'slug' => 'b']);

        Product::factory()->create(['category_id' => $categoryA->id, 'name' => 'Produk A']);
        Product::factory()->create(['category_id' => $categoryB->id, 'name' => 'Produk B']);

        $response = $this->get(route('catalog.index', ['category' => $categoryA->slug]));

        $response->assertStatus(200);
        $response->assertSee('Produk A');
        $response->assertDontSee('Produk B');
    }
}
