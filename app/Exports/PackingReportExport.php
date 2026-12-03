<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PackingReportExport
{
    protected Collection $records;
    protected array $chartData;
    protected string $mode;

    public function __construct(Collection $records, array $chartData, string $mode = 'daily')
    {
        $this->records = $records;
        $this->chartData = $chartData;
        $this->mode = $mode;
    }

    public function download(string $filename)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Packing');

        $sheetName = "'Laporan Packing'";
        $labels = $this->chartData['labels'] ?? [];
        $groupA = $this->chartData['A'] ?? [];
        $groupB = $this->chartData['B'] ?? [];
        $groupLokal = $this->chartData['Lokal'] ?? [];
        $totals = $this->chartData['Total'] ?? [];

        // [TAG: HEADER REKAP GRAFIK] Tabel sumber data grafik di bagian atas (baris 1..)
        $modeLabel = $this->mode === 'monthly' ? 'Bulan' : 'Tanggal';
        $sheet->setCellValue('A1', $modeLabel);
        $sheet->setCellValue('B1', 'Group A');
        $sheet->setCellValue('C1', 'Group B');
        $sheet->setCellValue('D1', 'Group Lokal');
        $sheet->setCellValue('E1', 'Total');

        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '135B9F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $summaryRow = 2;
        foreach ($labels as $idx => $label) {
            $sheet->setCellValue('A' . $summaryRow, $label);
            $sheet->setCellValue('B' . $summaryRow, (int) ($groupA[$idx] ?? 0));
            $sheet->setCellValue('C' . $summaryRow, (int) ($groupB[$idx] ?? 0));
            $sheet->setCellValue('D' . $summaryRow, (int) ($groupLokal[$idx] ?? 0));
            $sheet->setCellValue('E' . $summaryRow, (int) ($totals[$idx] ?? 0));
            $summaryRow++;
        }

        $lastSummaryRow = max(2, $summaryRow - 1);

        // [TAG: NATIVE EXCEL CHART] Grafik batang asli Excel sebelum tabel utama
        if (count($labels) > 0) {
            $dataSeriesLabels = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheetName}!\$B\$1", null, 1),
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheetName}!\$C\$1", null, 1),
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheetName}!\$D\$1", null, 1),
            ];

            $xAxisTickValues = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$sheetName}!\$A\$2:\$A\${$lastSummaryRow}", null, count($labels)),
            ];

            $dataSeriesValues = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$sheetName}!\$B\$2:\$B\${$lastSummaryRow}", null, count($labels)),
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$sheetName}!\$C\$2:\$C\${$lastSummaryRow}", null, count($labels)),
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$sheetName}!\$D\$2:\$D\${$lastSummaryRow}", null, count($labels)),
            ];

            $series = new DataSeries(
                DataSeries::TYPE_BARCHART,
                DataSeries::GROUPING_CLUSTERED,
                range(0, count($dataSeriesValues) - 1),
                $dataSeriesLabels,
                $xAxisTickValues,
                $dataSeriesValues
            );
            $series->setPlotDirection(DataSeries::DIRECTION_COL);

            $plotArea = new PlotArea(new Layout(), [$series]);
            $legend = new Legend(Legend::POSITION_TOP, null, false);
            $chartTitle = new Title('Grafik Jumlah Attribute Packing (' . ($this->mode === 'monthly' ? 'Per Bulan' : 'Per Hari') . ')');
            $yAxisLabel = new Title('Jumlah Attribute');

            $chart = new Chart(
                'chart_laporan_packing',
                $chartTitle,
                $legend,
                $plotArea,
                true,
                DataSeries::EMPTY_AS_ZERO,
                null,
                $yAxisLabel
            );

            $chartStartRow = $lastSummaryRow + 2;
            $chartEndRow = $chartStartRow + 16;
            $chart->setTopLeftPosition('A' . $chartStartRow);
            $chart->setBottomRightPosition('J' . $chartEndRow);
            $sheet->addChart($chart);

            $tableStartRow = $chartEndRow + 2;
        } else {
            $tableStartRow = $lastSummaryRow + 2;
        }

        // [TAG: TABEL DATA UTAMA] Header tabel laporan packing
        $headers = [
            'No', 'Date', 'Attribute', 'Group', 'Layout', 'No Sales Order/Customer',
            'Kondisi Coil', 'Plastik PE & VCI', 'Wrapping', 'Impraboard', 'ID & OD',
            'Pallet', 'Ikatan Bandazer', 'Label', 'Plat Inner', 'Plat Outer',
            'Iner Protector', 'Lainnya'
        ];

        $colIndex = 1;
        foreach ($headers as $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . $tableStartRow, $header);
            $colIndex++;
        }

        $sheet->getStyle("A{$tableStartRow}:R{$tableStartRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '135B9F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        // [TAG: ISI DATA TABEL]
        $rowNum = $tableStartRow + 1;
        $no = 1;
        foreach ($this->records as $item) {
            $values = [
                $no++,
                $item->date ? Carbon::parse($item->date)->format('Y-m-d H:i:s') : '-',
                $item->attribute,
                $item->group === 'Lokal' ? 'Group Lokal' : ($item->group ? 'Group ' . $item->group : '-'),
                $item->layout,
                $item->no_so,
                $item->kondisi_coil,
                $item->pe_vci,
                $item->wrapping,
                $item->impraboard,
                $item->id_od,
                $item->pallet,
                $item->bandazer,
                $item->label,
                $item->inner,
                $item->outer,
                $item->iner_protector,
                $item->lainnya,
            ];

            $colIndex = 1;
            foreach ($values as $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                $sheet->setCellValue($colLetter . $rowNum, $val);
                $colIndex++;
            }
            $rowNum++;
        }

        if ($rowNum > $tableStartRow + 1) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("A{$tableStartRow}:R{$lastDataRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        foreach (range('A', 'R') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->setIncludeCharts(true);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
