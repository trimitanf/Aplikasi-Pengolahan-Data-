<?php

namespace App\Services\Penandaan;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenandaanRekapExportService
{
    private const HEADER = 'F3F4F6';

    private const HIGHLIGHT = 'FFF59D';

    private const SUBSECTION = 'FFF9C4';

    private const GRID_LINE = 'CBD0D7';

    public function download(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $workbook = new Spreadsheet;
            $workbook->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11)->getColor()->setRGB('111827');
            $workbook->getDefaultStyle()->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            try {
                $sheet = $workbook->getActiveSheet()->setTitle('Rekap Penandaan');
                $tables = array_values($report['tables']);
                $lastColumn = Coordinate::stringFromColumnIndex(count($tables) * 8 - 1);
                $line = $this->writeTitle($sheet, $report['periodLabel'], $report['notes'], count($tables), $lastColumn);

                $line = $this->writeMonthly($sheet, $report, $line, $lastColumn) + 2;
                $sheet->getRowDimension($line - 1)->setRowHeight(8);
                $last = $line;
                foreach ($tables as $position => $table) {
                    $last = max($last, $this->writeCommodity($sheet, $table, $line, $position));
                }
                $this->setPrintLayout($sheet, $last, $lastColumn);

                (new Xlsx($workbook))->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function writeTitle(Worksheet $sheet, string $period, array $notes, int $panelCount, string $lastColumn): int
    {
        for ($position = 0; $position < $panelCount; $position++) {
            foreach ($this->panelColumns($position) as $index => $column) {
                $sheet->getColumnDimension($column)->setWidth([19, 15, 12, 8.5, 11, 8.5, 10][$index]);
            }
            if ($position < $panelCount - 1) {
                $gap = Coordinate::stringFromColumnIndex(8 * ($position + 1));
                $sheet->getColumnDimension($gap)->setWidth(3.5);
            }
        }
        $sheet->getDefaultRowDimension()->setRowHeight(14);
        $sheet->getSheetView()->setZoomScale(75);
        $sheet->setShowGridlines(false)->freezePane('A3');

        $this->writeLabel($sheet, 'A', $lastColumn, 1, 'Rekap Data Pengawasan Penandaan');
        $this->writeLabel($sheet, 'A', $lastColumn, 2, 'Periode laporan '.$period);
        $sheet->getStyle("A1:{$lastColumn}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $this->headline($sheet, "A1:{$lastColumn}2", 'F8FAFC');
        $sheet->getStyle('A1')->getFont()->setSize(17);
        $sheet->getRowDimension(1)->setRowHeight(27);
        $sheet->getRowDimension(2)->setRowHeight(19);

        $line = 4;
        foreach ($notes as $note) {
            $this->writeLabel($sheet, 'A', $lastColumn, $line, $note);
            $style = $sheet->getStyle("A{$line}:{$lastColumn}{$line}");
            $style->getFont()->setSize(10)->getColor()->setRGB('78350F');
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFBEB');
            $style->getAlignment()->setIndent(1)->setWrapText(true);
            $sheet->getRowDimension($line)->setRowHeight(17);
            $line++;
        }
        $sheet->getRowDimension(3)->setRowHeight(8);
        if ($notes !== []) {
            $sheet->getRowDimension($line++)->setRowHeight(8);
        }

        return $line;
    }

    private function writeCommodity(Worksheet $sheet, array $table, int $line, int $position): int
    {
        [$label, $labelEnd, $total, $mk, $mkRate, $tmk, $tmkRate] = $this->panelColumns($position);
        $first = $line;
        $this->writeLabel($sheet, $label, $labelEnd, $line, $table['label']);
        $sheet->fromArray(['Jumlah Diawasi', 'MK', '% MK', 'TMK', '% TMK'], null, "{$total}{$line}");
        $this->headline($sheet, "{$label}{$line}:{$tmkRate}{$line}", self::HEADER);
        $sheet->getStyle("{$total}{$line}:{$tmkRate}{$line}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension($line++)->setRowHeight(28);

        foreach ($table['summary'] as $index => $row) {
            if ($index === 1) {
                $this->writeLabel($sheet, $label, $tmkRate, $line, 'Rincian berdasarkan asal produk');
                $this->headline($sheet, "{$label}{$line}:{$tmkRate}{$line}", self::SUBSECTION);
                $sheet->getRowDimension($line++)->setRowHeight(17);
            }
            $this->writeLabel($sheet, $label, $labelEnd, $line, $index === 0 ? 'Total Pengawasan Penandaan' : $row['label']);
            $localLine = $line + 2;
            $importLine = $line + 3;
            $sheet->fromArray([
                "={$mk}{$line}+{$tmk}{$line}",
                $index === 0 ? "={$mk}{$localLine}+{$mk}{$importLine}" : $row['mk'],
                "=IF({$total}{$line}=0,\"\",{$mk}{$line}/{$total}{$line})",
                $index === 0 ? "={$tmk}{$localLine}+{$tmk}{$importLine}" : $row['tmk'],
                "=IF({$total}{$line}=0,\"\",{$tmk}{$line}/{$total}{$line})",
            ], null, "{$total}{$line}", true);
            $this->formatNumbers($sheet, $line, [$total, $mk, $tmk], [$mkRate, $tmkRate]);
            if ($index === 0) {
                $this->headline($sheet, "{$label}{$line}:{$tmkRate}{$line}", self::HIGHLIGHT);
                $sheet->getRowDimension($line)->setRowHeight(17);
            } else {
                $sheet->getStyle("{$label}{$line}")->getAlignment()->setIndent(1);
                $sheet->getStyle("{$mk}{$line}")->getFont()->getColor()->setRGB('047857');
                $sheet->getStyle("{$tmk}{$line}")->getFont()->getColor()->setRGB('B91C1C');
            }
            $line++;
        }

        $this->writeLabel($sheet, $label, $mk, $line, 'Uraian TMK');
        $sheet->setCellValue("{$mkRate}{$line}", 'Jumlah Temuan');
        $this->writeLabel($sheet, $tmk, $tmkRate, $line, '% Temuan');
        $this->headline($sheet, "{$label}{$line}:{$tmkRate}{$line}", self::HIGHLIGHT);
        $sheet->getStyle("{$mkRate}{$line}:{$tmkRate}{$line}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension($line++)->setRowHeight(27);

        $firstDetail = $line + 1;
        $detailTypes = array_count_values(array_column($table['details'], 'type'));
        $lastChild = $line + $detailTypes['child'];
        $detailTotal = $line + count($table['details']) - 1;
        $lastDetail = $detailTotal - 1;
        $denominator = '$'.$mkRate.'$'.$detailTotal;
        foreach ($table['details'] as $detail) {
            $this->writeLabel($sheet, $label, $mk, $line, $detail['label']);
            $sheet->mergeCells("{$tmk}{$line}:{$tmkRate}{$line}");
            $count = match ($detail['type']) {
                'subtotal' => "=SUM({$mkRate}{$firstDetail}:{$mkRate}{$lastChild})",
                'total' => "=SUM({$mkRate}{$firstDetail}:{$mkRate}{$lastDetail})",
                default => $detail['count'],
            };
            $sheet->fromArray([
                $count,
                "=IF({$denominator}=0,\"\",{$mkRate}{$line}/{$denominator})",
            ], null, "{$mkRate}{$line}", true);
            $this->formatNumbers($sheet, $line, [$mkRate], [$tmk]);
            $sheet->getStyle("{$mkRate}{$line}")->getFont()->getColor()->setRGB('B91C1C');
            if ($detail['type'] === 'child') {
                $sheet->getStyle("{$label}{$line}")->getAlignment()->setIndent(1);
            }
            if ($detail['type'] === 'subtotal' || $detail['type'] === 'total') {
                $this->headline($sheet, "{$label}{$line}:{$tmkRate}{$line}", $detail['type'] === 'subtotal' ? self::SUBSECTION : 'F9FAFB');
                $sheet->getRowDimension($line)->setRowHeight(17);
            }
            $line++;
        }

        $this->grid($sheet, "{$label}{$first}:{$tmkRate}".($line - 1));

        return $line - 1;
    }

    private function writeMonthly(Worksheet $sheet, array $report, int $line, string $lastColumn): int
    {
        $this->writeLabel($sheet, 'A', $lastColumn, $line, 'Rekap Bulanan');
        $this->headline($sheet, "A{$line}:{$lastColumn}{$line}", self::HEADER);
        $sheet->getRowDimension($line++)->setRowHeight(21);
        $sheet->getRowDimension($line++)->setRowHeight(8);

        $commodities = array_keys($report['tables']);
        $ends = [];
        foreach ($report['monthlySections'] as $position => $section) {
            $ends[] = $this->writeMonthlyTable($sheet, $section, $commodities, $report['months'], $report['monthly'], $line, $position);
        }

        return max($ends);
    }

    private function writeMonthlyTable(Worksheet $sheet, array $section, array $commodities, array $months, array $monthly, int $line, int $position): int
    {
        [$label, $oba, $obaEnd, $sk, $skEnd, $ok, $okEnd] = $this->panelColumns($position);
        $pairs = [[$oba, $obaEnd], [$sk, $skEnd], [$ok, $okEnd]];
        $headings = array_values($section['columns']);
        $keys = array_keys($section['columns']);
        $paired = count($keys) === 2;
        $first = $line;
        $this->writeLabel($sheet, $label, $okEnd, $line, $section['title']);
        $this->headline($sheet, "{$label}{$line}:{$okEnd}{$line}", self::HIGHLIGHT);
        $sheet->getRowDimension($line++)->setRowHeight(18);

        $header = $line;
        $sheet->setCellValue("{$label}{$line}", 'Bulan');
        $sheet->mergeCells("{$label}{$line}:{$label}".($line + 1));
        foreach ($pairs as $index => [$start, $end]) {
            $this->writeLabel($sheet, $start, $end, $line, $commodities[$index]);
            if ($paired) {
                $sheet->fromArray($headings, null, $start.($line + 1));
            } else {
                $this->writeLabel($sheet, $start, $end, $line + 1, $headings[0]);
            }
        }
        $this->headline($sheet, "{$label}{$line}:{$okEnd}{$line}", self::HEADER);
        $sheet->getRowDimension($line++)->setRowHeight(17);
        $this->headline($sheet, "{$oba}{$line}:{$okEnd}{$line}", self::SUBSECTION);
        $sheet->getRowDimension($line++)->setRowHeight(32);
        $sheet->getStyle("{$oba}{$header}:{$okEnd}".($line - 1))->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);

        $firstMonth = $line;
        foreach ($monthly as $month => $counts) {
            $sheet->setCellValue("{$label}{$line}", $months[$month]);
            foreach ($pairs as $index => [$start, $end]) {
                $commodity = $commodities[$index];
                if (! $paired) {
                    $sheet->mergeCells("{$start}{$line}:{$end}{$line}");
                }
                $values = array_map(fn (string $key) => $counts[$commodity][$key], $keys);
                $sheet->fromArray($values, null, "{$start}{$line}", true);
                $this->formatNumbers($sheet, $line, $paired ? [$start, $end] : [$start]);
            }
            $line++;
        }

        $lastMonth = $line - 1;
        $sheet->setCellValue("{$label}{$line}", 'Total');
        $this->headline($sheet, "{$label}{$line}:{$okEnd}{$line}", self::SUBSECTION);
        foreach ($pairs as [$start, $end]) {
            if (! $paired) {
                $sheet->mergeCells("{$start}{$line}:{$end}{$line}");
            }
            $columns = $paired ? [$start, $end] : [$start];
            foreach ($columns as $column) {
                $sheet->setCellValue("{$column}{$line}", "=SUM({$column}{$firstMonth}:{$column}{$lastMonth})");
            }
            $this->formatNumbers($sheet, $line, $columns);
        }
        $this->grid($sheet, "{$label}{$first}:{$okEnd}{$line}");

        return $line;
    }

    private function panelColumns(int $position): array
    {
        $first = 1 + 8 * $position;

        return array_map(Coordinate::stringFromColumnIndex(...), range($first, $first + 6));
    }

    private function writeLabel(Worksheet $sheet, string $start, string $end, int $line, string $text): void
    {
        $sheet->mergeCells("{$start}{$line}:{$end}{$line}")->setCellValue("{$start}{$line}", $text);
    }

    private function formatNumbers(Worksheet $sheet, int $row, array $counts, array $percentages = []): void
    {
        foreach (['#,##0' => $counts, '0.00%' => $percentages] as $format => $columns) {
            foreach ($columns as $column) {
                $style = $sheet->getStyle("{$column}{$row}");
                $style->getNumberFormat()->setFormatCode($format);
                $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
        }
    }

    private function grid(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::GRID_LINE);
    }

    private function headline(Worksheet $sheet, string $range, string $color): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
    }

    private function setPrintLayout(Worksheet $sheet, int $last, string $lastColumn): void
    {
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A3)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 2)
            ->setPrintArea("A1:{$lastColumn}{$last}");
        $sheet->getPageMargins()->setTop(0.3)->setBottom(0.45)->setLeft(0.3)->setRight(0.3);
        $sheet->getHeaderFooter()->setOddFooter('&LRekap Data Pengawasan Penandaan&RHalaman &P / &N');
    }
}
