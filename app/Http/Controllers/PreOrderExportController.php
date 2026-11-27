<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PreOrderExportController extends Controller
{
    /**
     * Export the Pre-Order matrix as a formatted Excel-compatible workbook.
     */
    public function exportSpreadsheet(Product $product): BinaryFileResponse
    {
        $fileName = 'Rekap-PO-'.$product->slug.'-'.now()->format('Ymd-His').'.xlsx';
        $items = $this->getRecapItems($product);
        $matrix = $this->buildOrderMatrix($product, $items);
        $temporaryFile = tempnam(sys_get_temp_dir(), 'rekap-po-');

        if ($temporaryFile === false) {
            abort(500, 'Gagal membuat berkas export.');
        }

        $options = new Options;
        $columnCount = count($matrix['columns']) + 2;
        $totalColumnIndex = $columnCount - 1;
        $options->setColumnWidth(30, 1);
        $options->setColumnWidthForRange(12, 2, $totalColumnIndex);
        $options->setColumnWidth(16, $columnCount);
        $options->mergeCells(0, 1, $columnCount - 1, 1);
        $options->mergeCells(0, 2, $columnCount - 1, 2);
        $options->mergeCells(0, 3, $columnCount - 1, 3);
        $options->mergeCells(0, 5, 0, 6);
        $options->mergeCells($totalColumnIndex, 5, $totalColumnIndex, 6);

        $columnIndex = 1;
        foreach ($matrix['colorGroups'] as $group) {
            $lastColumn = $columnIndex + count($group['columns']) - 1;
            if ($lastColumn > $columnIndex) {
                $options->mergeCells($columnIndex, 5, $lastColumn, 5);
            }
            $columnIndex = $lastColumn + 1;
        }

        $writer = new Writer($options);

        try {
            $writer->openToFile($temporaryFile);
            $writer->setCreator(Setting::get('store_name', 'Maelani Collection'));

            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Rekap Pre-Order');
            $sheet->setPrintTitleRows('5:6');

            $writer->addRow(
                Row::fromValues(['REKAP PESANAN PRE-ORDER - '.mb_strtoupper($product->name)], $this->exportTitleStyle())
                    ->setHeight(30),
            );
            $writer->addRow(
                Row::fromValues(['Nama Produk: '.$product->name], $this->exportSubtitleStyle())
                    ->setHeight(22),
            );
            $writer->addRow(
                Row::fromValues([
                    'Dicetak: '.now()->format('d/m/Y H:i')
                        .'  |  Tutup PO: '.($product->pre_order_close_at?->format('d/m/Y H:i') ?? 'Tidak ditentukan'),
                ], $this->exportMetaStyle())
                    ->setHeight(20),
            );
            $writer->addRow(Row::fromValues());

            $groupHeader = array_fill(0, $columnCount, '');
            $groupHeader[0] = 'NAMA AGEN/PEMBELI';
            $columnIndex = 1;
            foreach ($matrix['colorGroups'] as $group) {
                $groupHeader[$columnIndex] = $group['name'];
                $columnIndex += count($group['columns']);
            }
            $groupHeader[$totalColumnIndex] = 'TOTAL PCS';
            $writer->addRow(Row::fromValues(
                $groupHeader,
                $this->exportGroupHeaderStyle(),
            )->setHeight(32));

            $writer->addRow(Row::fromValues(
                ['', ...array_column($matrix['columns'], 'label'), ''],
                $this->exportColumnHeaderStyle(),
            )->setHeight(24));

            $rowStyles = [$this->exportDataStyle(), $this->exportAlternateDataStyle()];
            foreach ($matrix['buyers'] as $index => $buyer) {
                $rowStyleIndex = $index % 2;
                $values = [$buyer['name']];
                $quantityStyles = [];
                foreach ($matrix['columns'] as $columnIndex => $column) {
                    $values[] = $buyer['quantities'][$column['key']] ?? 0;
                    $quantityStyles[$columnIndex + 1] = $this->exportQuantityStyle($rowStyleIndex === 1);
                }
                $values[] = array_sum($buyer['quantities']);
                $quantityStyles[$totalColumnIndex] = $this->exportQuantityStyle($rowStyleIndex === 1);

                $writer->addRow(Row::fromValuesWithStyles(
                    $values,
                    $rowStyles[$rowStyleIndex],
                    $quantityStyles,
                )->setHeight(21));
            }

            $writer->addRow(Row::fromValues(
                ['TOTAL', ...array_map(
                    fn (array $column): int => $matrix['totals'][$column['key']] ?? 0,
                    $matrix['columns'],
                ), array_sum($matrix['totals'])],
                $this->exportTotalStyle(),
            )->setHeight(24));
            $writer->close();
        } catch (\Throwable $exception) {
            @unlink($temporaryFile);

            throw $exception;
        }

        return response()
            ->download(
                $temporaryFile,
                $fileName,
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            )
            ->deleteFileAfterSend(true);
    }

    /**
     * Export Pre-Order recap as PDF document
     */
    public function exportPdf(Product $product)
    {
        $items = $this->getRecapItems($product);
        $matrix = $this->buildOrderMatrix($product, $items);

        $storeName = Setting::get('store_name', 'Maelani Collection');

        $pdf = Pdf::loadView('pdf.preorder-rekap', [
            'product' => $product,
            'colorGroups' => $matrix['colorGroups'],
            'columns' => $matrix['columns'],
            'buyers' => $matrix['buyers'],
            'totals' => $matrix['totals'],
            'storeName' => $storeName,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Rekap-PO-'.$product->slug.'-'.now()->format('Ymd').'.pdf');
    }

    /**
     * @return EloquentCollection<int, OrderItem>
     */
    private function getRecapItems(Product $product): EloquentCollection
    {
        return OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($query) => $query->where('status', '!=', Order::STATUS_CANCELLED))
            ->with(['order.user', 'productVariant'])
            ->get();
    }

    private function exportTitleStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(15)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('263445')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function exportSubtitleStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor('263445')
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function exportMetaStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontItalic()
            ->setFontColor('64748B')
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function exportGroupHeaderStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('334155')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->exportCellBorder('FFFFFF'));
    }

    private function exportColumnHeaderStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor('334155')
            ->setBackgroundColor('E9EEF5')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->exportCellBorder());
    }

    private function exportDataStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setFontColor('263445')
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->exportCellBorder());
    }

    private function exportAlternateDataStyle(): Style
    {
        return $this->exportDataStyle()->setBackgroundColor('F8FAFC');
    }

    private function exportQuantityStyle(bool $alternate): Style
    {
        return $this->exportDataStyle()
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBackgroundColor($alternate ? 'F8FAFC' : Color::WHITE);
    }

    private function exportTotalStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor('5B4B10')
            ->setBackgroundColor('F5EFD7')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->exportCellBorder('C5AD3E'));
    }

    private function exportCellBorder(string $color = 'CBD5E1'): Border
    {
        return new Border(
            new BorderPart(Border::LEFT, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::RIGHT, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::TOP, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::BOTTOM, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
        );
    }

    /**
     * @param  EloquentCollection<int, OrderItem>  $items
     * @return array{
     *     colorGroups: list<array{name: string, columns: list<array{key: string, label: string}>}>,
     *     columns: list<array{key: string, label: string}>,
     *     buyers: list<array{name: string, quantities: array<string, int>}>,
     *     totals: array<string, int>
     * }
     */
    private function buildOrderMatrix(Product $product, EloquentCollection $items): array
    {
        $product->loadMissing('variants');

        $columnsByColor = [];
        $variantColumnKeys = [];

        foreach ($product->variants as $variant) {
            $color = trim((string) $variant->color) ?: 'Tanpa warna';
            $size = trim((string) $variant->size) ?: 'Standar';
            $key = json_encode([$color, $size], JSON_THROW_ON_ERROR);

            $columnsByColor[$color][$key] ??= ['key' => $key, 'label' => $size];
            $variantColumnKeys[$variant->id] = $key;
        }

        foreach ($items as $item) {
            if ($item->product_variant_id !== null && isset($variantColumnKeys[$item->product_variant_id])) {
                continue;
            }

            $color = trim((string) $item->productVariant?->color) ?: 'Tanpa warna';
            $size = trim((string) $item->productVariant?->size) ?: 'Standar';
            $key = json_encode([$color, $size], JSON_THROW_ON_ERROR);

            $columnsByColor[$color][$key] ??= ['key' => $key, 'label' => $size];
            if ($item->product_variant_id !== null) {
                $variantColumnKeys[$item->product_variant_id] = $key;
            }
        }

        if ($columnsByColor === []) {
            $key = json_encode(['Tanpa warna', 'Standar'], JSON_THROW_ON_ERROR);
            $columnsByColor['Tanpa warna'][$key] = ['key' => $key, 'label' => 'Standar'];
        }

        $colorGroups = [];
        $columns = [];
        foreach ($columnsByColor as $color => $groupColumns) {
            $columns = array_merge($columns, array_values($groupColumns));

            $colorGroups[] = [
                'name' => $color,
                'columns' => array_values($groupColumns),
            ];
        }

        $buyersById = [];
        $totals = array_fill_keys(array_column($columns, 'key'), 0);

        foreach ($items as $item) {
            $buyerId = (string) $item->order->user_id;
            $columnKey = $item->product_variant_id !== null
                ? ($variantColumnKeys[$item->product_variant_id] ?? null)
                : json_encode(
                    [
                        trim((string) $item->productVariant?->color) ?: 'Tanpa warna',
                        trim((string) $item->productVariant?->size) ?: 'Standar',
                    ],
                    JSON_THROW_ON_ERROR,
                );

            if ($columnKey === null) {
                continue;
            }

            $buyersById[$buyerId] ??= [
                'name' => $item->order->user?->name ?: $item->order->customer_name,
                'quantities' => array_fill_keys(array_column($columns, 'key'), 0),
            ];
            $buyersById[$buyerId]['quantities'][$columnKey] += $item->quantity;
            $totals[$columnKey] += $item->quantity;
        }

        $buyers = array_values($buyersById);
        usort($buyers, fn (array $first, array $second) => strnatcasecmp($first['name'], $second['name']));

        return [
            'colorGroups' => $colorGroups,
            'columns' => $columns,
            'buyers' => $buyers,
            'totals' => $totals,
        ];
    }

    /**
     * Export Order Invoice PDF
     */
    public function exportInvoicePdf(Request $request, Order $order)
    {
        $user = $request->user();

        abort_unless(
            $order->user_id === $user?->getKey() || $user?->hasAdminAccess(),
            404,
        );

        $order->load(['items.product', 'items.productVariant', 'user', 'shipments.items.orderItem']);
        $storeName = Setting::get('store_name', 'Maelani Collection');
        $storeTagline = Setting::get('store_tagline', 'Koleksi Busana Muslimah Elegan & Anggun');
        $whatsapp = Setting::get('whatsapp_number', '081249781394');
        $bankInfo = Setting::get('bank_info', 'Informasi rekening dapat dikonfirmasi melalui admin Maelani Collection.');
        $address = Setting::get('address', 'Jakarta, Indonesia');
        $logoDataUri = 'data:image/png;base64,'.base64_encode(File::get(public_path('images/logo.png')));

        $pdf = Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'minimumDpAmount' => $order->getMinimumDpAmount(),
            'minimumDpPercentage' => $order->getMinimumDpPercentage(),
            'logoDataUri' => $logoDataUri,
            'storeName' => $storeName,
            'storeTagline' => $storeTagline,
            'whatsapp' => $whatsapp,
            'bankInfo' => $bankInfo,
            'address' => $address,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Invoice-'.$order->order_number.'.pdf');
    }
}
