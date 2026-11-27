<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $statusOptions = Order::customerStatusFilterOptions();
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys($statusOptions))],
        ]);
        $selectedStatus = $validated['status'] ?? null;

        $orders = auth()->user()->orders()
            ->with(['items.product', 'shipments.items.orderItem'])
            ->when($selectedStatus, fn ($query) => $query->filterByCustomerStatus($selectedStatus))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('orders.history', [
            'orders' => $orders,
            'statusOptions' => $statusOptions,
            'selectedStatus' => $selectedStatus,
        ]);
    }

    public function billingIndex(Request $request): View
    {
        $statusOptions = Order::customerStatusFilterOptions();
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys($statusOptions))],
        ]);
        $selectedStatus = $validated['status'] ?? null;

        $orders = $request->user()->orders()
            ->with('items')
            ->when($selectedStatus, fn ($query) => $query->filterByCustomerStatus($selectedStatus))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('orders.billing-index', [
            'orders' => $orders,
            'statusOptions' => $statusOptions,
            'selectedStatus' => $selectedStatus,
        ]);
    }

    public function billing(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()?->getKey(), 404);

        $order->load(['items', 'shipments.items.orderItem']);

        return view('orders.billing', [
            'order' => $order,
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $cancelled = DB::transaction(function () use ($request, $order): bool {
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedOrder->user_id === $request->user()?->getKey(), 404);

            if ($lockedOrder->status !== Order::STATUS_PENDING) {
                return false;
            }

            $lockedOrder->update(['status' => Order::STATUS_CANCELLED]);

            return true;
        });

        if (! $cancelled) {
            return back()->with('error', 'Pesanan hanya dapat dibatalkan selama status Menunggu Konfirmasi.');
        }

        return back()->with('success', 'Pesanan berhasil dibatalkan dan stok telah dikembalikan.');
    }

    /**
     * Teruskan permintaan konfirmasi ulang dari pelanggan ke admin panel.
     */
    public function reconfirm(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()?->getKey(), 404);

        if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED])) {
            return back()->with('error', 'Pesanan ini sudah melewati tahap konfirmasi, jadi konfirmasi ulang tidak diperlukan.');
        }

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
            'order_id' => ['nullable'],
            'order_number' => ['nullable'],
        ]);

        $order->update([
            'reconfirmed_at' => now(),
            'reconfirm_note' => $validated['message'] ?? null,
        ]);

        $admins = User::where('role', User::ROLE_ADMIN)->get();

        if ($admins->isNotEmpty()) {
            Notification::make()
                ->title('Konfirmasi ulang dari '.$order->customer_name)
                ->body(
                    'Pesanan '.$order->order_number.' ('.$order->getStatusLabel().') meminta konfirmasi ulang.'
                    .(($validated['message'] ?? null) !== null ? ' Pesan pelanggan: "'.$validated['message'].'"' : '')
                )
                ->icon('heroicon-o-bell-alert')
                ->color('warning')
                ->sendToDatabase($admins);
        }

        return back()->with('success', 'Konfirmasi ulang Anda sudah diteruskan ke admin. Mohon tunggu tanggapan berikutnya.');
    }
}
