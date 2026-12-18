<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvaluatorReportExport
{
    public static function download(array $rekapRows, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($rekapRows) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Rekap Evaluator');

            $headers = [
                'A1' => 'NO',
                'B1' => 'EVALUATOR',
                'C1' => 'UPT',
                'D1' => 'JUMLAH BARIS',
                'E1' => 'TERAKHIR MENGERJAKAN',
            ];

            foreach ($headers as $cell => $text) {
                $sheet->setCellValue($cell, $text);
            }

            $sheet->getStyle('A1:E1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);

            $rowNum = 2;
            foreach ($rekapRows as $idx => $item) {
                $uptCount = max(1, count($item['upt_list']));
                $startRow = $rowNum;
                $endRow = $rowNum + $uptCount - 1;

                $waktuFormatted = $item['latest_timestamp'] > 0
                    ? "{$item['hari_formatted']}, {$item['tanggal_formatted']} ({$item['jam_terakhir']} WIB)"
                    : '-';

                if (empty($item['upt_list'])) {
                    $sheet->setCellValue("A{$startRow}", $idx + 1);
                    $sheet->setCellValueExplicit("B{$startRow}", $item['evaluator_name'], DataType::TYPE_STRING);
                    $sheet->setCellValue("C{$startRow}", 'Belum ada UPT dikerjakan');
                    $sheet->setCellValue("D{$startRow}", 0);
                    $sheet->setCellValue("E{$startRow}", $waktuFormatted);
                } else {
                    foreach ($item['upt_list'] as $uIdx => $u) {
                        $currentRow = $startRow + $uIdx;
                        $sheet->setCellValue("C{$currentRow}", ($uIdx + 1) . ". {$u['nama']}");
                    }

                    $sheet->setCellValue("A{$startRow}", $idx + 1);
                    $sheet->setCellValueExplicit("B{$startRow}", $item['evaluator_name'], DataType::TYPE_STRING);
                    $sheet->setCellValue("D{$startRow}", $item['total_baris']);
                    $sheet->setCellValue("E{$startRow}", $waktuFormatted);

                    if ($uptCount > 1) {
                        $sheet->mergeCells("A{$startRow}:A{$endRow}");
                        $sheet->mergeCells("B{$startRow}:B{$endRow}");
                        $sheet->mergeCells("D{$startRow}:D{$endRow}");
                        $sheet->mergeCells("E{$startRow}:E{$endRow}");
                    }
                }

                $rowNum = $endRow + 1;
            }

            if ($rowNum > 2) {
                $lastRow = $rowNum - 1;
                $sheet->getStyle("A2:E{$lastRow}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle("A2:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D2:D{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E2:E{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            foreach (range('A', 'E') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
