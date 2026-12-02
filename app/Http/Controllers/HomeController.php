<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::active()->ordered()->withCount('products')->get();

        $query = Product::active()->with(['category', 'primaryImage', 'images', 'variants', 'events']);

        // Event promo yang sedang berlangsung (untuk section banner homepage)
        $event = Event::ongoing()->latest('starts_at')->first();

        if ($event !== null) {
            $event->load(['products' => fn ($q) => $q->active()
                ->with(['category', 'primaryImage', 'images', 'variants', 'events'])
                ->orderBy('event_product.created_at')
                ->limit(8)]);
        }

        // Filter Kategori
        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Filter Tipe (Ready Stock vs Pre-Order)
        if ($request->filled('type') && in_array($request->type, [Product::TYPE_READY_STOCK, Product::TYPE_PRE_ORDER])) {
            $query->where('type', $request->type);
        }

        // Filter Pencarian Nama / Deskripsi
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Pengurutan
        $sort = $request->get('sort', 'newest');
        match ($sort) {
            'price_asc' => $query->orderBy('base_price', 'asc'),
            'price_desc' => $query->orderBy('base_price', 'desc'),
            'oldest' => $query->orderBy('created_at', 'asc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        $products = $query->paginate(12)->withQueryString();
        $products->getCollection()->each(
            function (Product $product) use ($request): void {
                $priceRange = $product->getPriceRangeForUser($request->user());
                $product->setAttribute('storefront_price_min', $priceRange['min']);
                $product->setAttribute('storefront_price_max', $priceRange['max']);
            },
        );

        return view('home', [
            'categories' => $categories,
            'event' => $event,
            'products' => $products,
            'currentCategory' => $request->category,
            'currentType' => $request->type,
            'currentSort' => $sort,
            'searchQuery' => $request->search,
        ]);
    }
}
