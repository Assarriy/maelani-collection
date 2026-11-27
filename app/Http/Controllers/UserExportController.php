<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserExportController extends Controller
{
    /**
     * Unduh data pengguna (nama, email, WhatsApp, tipe akun) dalam format Excel (khusus admin).
     */
    public function exportSpreadsheet(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->hasAdminAccess(), 403);

        $users = User::query()
            ->orderBy('name')
            ->get(['name', 'email', 'phone', 'role']);

        $fileName = 'Data-Pengguna-'.now()->format('Ymd-His').'.xlsx';
        $temporaryFile = tempnam(sys_get_temp_dir(), 'data-pengguna-');

        if ($temporaryFile === false) {
            abort(500, 'Gagal membuat berkas export.');
        }

        $options = new Options;
        $options->setColumnWidth(30, 1);
        $options->setColumnWidth(38, 2);
        $options->setColumnWidth(20, 3);
        $options->setColumnWidth(24, 4);
        $options->mergeCells(0, 1, 3, 1);
        $options->mergeCells(0, 2, 3, 2);

        $writer = new Writer($options);

        try {
            $writer->openToFile($temporaryFile);
            $writer->setCreator(Setting::get('store_name', 'Maelani Collection'));

            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Data Pengguna');
            $sheet->setPrintTitleRows('1:4');
            $sheet->setAutoFilter(new AutoFilter(0, 4, 3, max(4, 4 + $users->count())));

            $writer->addRow(
                Row::fromValues(
                    ['DAFTAR PENGGUNA & PELANGGAN '.strtoupper(Setting::get('store_name', 'Maelani Collection'))],
                    $this->titleStyle(),
                )->setHeight(30),
            );

            $writer->addRow(
                Row::fromValues(
                    ['Total '.$users->count().' akun  •  Diunduh '.now()->format('d/m/Y H:i')],
                    $this->subtitleStyle(),
                )->setHeight(18),
            );

            $writer->addRow(Row::fromValues());

            $writer->addRow(
                Row::fromValues(
                    ['Nama', 'Email', 'WhatsApp', 'Tipe Akun'],
                    $this->headerStyle(),
                )->setHeight(24),
            );

            $rowStyles = [$this->dataStyle(), $this->alternateDataStyle()];

            foreach ($users as $index => $user) {
                $writer->addRow(Row::fromValues([
                    $user->name,
                    $user->email,
                    $user->phone ?: '-',
                    $user->getRoleLabel(),
                ], $rowStyles[$index % 2]));
            }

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
     * Gaya judul dokumen pada baris pertama.
     */
    private function titleStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(15)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('4D421B')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    /**
     * Gaya keterangan jumlah data dan waktu unduh.
     */
    private function subtitleStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontItalic()
            ->setFontColor('6B6B6B')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    /**
     * Gaya baris kepala tabel.
     */
    private function headerStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('8B7B21')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->cellBorder('8B7B21'));
    }

    /**
     * Gaya baris data.
     */
    private function dataStyle(): Style
    {
        return (new Style)
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->cellBorder());
    }

    /**
     * Gaya baris data dengan latar selang-seling agar mudah dibaca.
     */
    private function alternateDataStyle(): Style
    {
        return $this->dataStyle()->setBackgroundColor('FAF9F2');
    }

    /**
     * Garis tipis untuk setiap sel tabel.
     */
    private function cellBorder(string $color = 'D9D4BF'): Border
    {
        return new Border(
            new BorderPart(Border::LEFT, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::RIGHT, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::TOP, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::BOTTOM, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
        );
    }
}
