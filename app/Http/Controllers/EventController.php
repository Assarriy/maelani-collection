<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Tampilkan halaman landing event yang sedang berlangsung
     */
    public function show(string $slug): View
    {
        $event = Event::ongoing()->where('slug', $slug)->firstOrFail();

        $event->load(['products' => fn ($q) => $q->active()
            ->with(['category', 'primaryImage', 'images', 'variants', 'events'])
            ->orderBy('event_product.created_at')]);

        return view('events.show', [
            'event' => $event,
            'products' => $event->products,
        ]);
    }
}
