<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(string $slug): View
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'images', 'events', 'variants' => fn ($q) => $q->active()])
            ->firstOrFail();

        $relatedProducts = Product::active()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with(['category', 'primaryImage', 'events', 'variants' => fn ($query) => $query->active()])
            ->take(4)
            ->get();

        $user = auth()->user();

        return view('products.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'user' => $user,
        ]);
    }
}
