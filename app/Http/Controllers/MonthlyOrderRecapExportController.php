<?php

namespace App\Http\Controllers;

use App\Filament\Pages\MonthlyOrderRecap;
use App\Models\Setting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class MonthlyOrderRecapExportController extends Controller
{
    /**
     * Unduh rekapitulasi pesanan bulanan semua akun dalam format PDF (khusus admin).
     */
    public function exportPdf(Request $request): Response
    {
        abort_unless($request->user()?->hasAdminAccess(), 403);

        $month = $this->resolveMonth($request);

        $recaps = MonthlyOrderRecap::recapsForMonth($month);

        $pdf = Pdf::loadView('pdf.monthly-order-recap', [
            'month' => $month,
            'monthLabel' => MonthlyOrderRecap::formatMonth($month),
            'recaps' => $recaps,
            'totalAccounts' => $recaps->count(),
            'totalOrders' => $recaps->sum('order_count'),
            'totalPcs' => $recaps->sum('total_pcs'),
            'totalSpent' => $recaps->sum('total_nominal'),
            'storeName' => Setting::get('store_name', 'Maelani Collection'),
            'whatsapp' => Setting::get('whatsapp_number', '081249781394'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Rekap-Pesanan-Bulanan-'.$month.'.pdf');
    }

    /**
     * Unduh rekapitulasi pesanan bulanan satu akun dalam format PDF (khusus admin).
     */
    public function exportUserPdf(Request $request, User $user): Response
    {
        abort_unless($request->user()?->hasAdminAccess(), 403);

        $month = $this->resolveMonth($request);

        $orders = MonthlyOrderRecap::ordersForMonth($month, $user->id);
        $recap = $orders->isNotEmpty()
            ? MonthlyOrderRecap::summarizeUserOrders($orders)
            : null;

        $pdf = Pdf::loadView('pdf.monthly-order-recap-user', [
            'month' => $month,
            'monthLabel' => MonthlyOrderRecap::formatMonth($month),
            'recapUser' => $user,
            'orders' => $orders,
            'recap' => $recap,
            'storeName' => Setting::get('store_name', 'Maelani Collection'),
            'whatsapp' => Setting::get('whatsapp_number', '081249781394'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Rekap-Pesanan-'.Str::slug($user->name).'-'.$month.'.pdf');
    }

    /**
     * Ambil parameter bulan dari request (format Y-m), fallback ke bulan berjalan.
     */
    private function resolveMonth(Request $request): string
    {
        $month = $request->query('month');

        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)
            ? $month
            : now()->format('Y-m');
    }
}
