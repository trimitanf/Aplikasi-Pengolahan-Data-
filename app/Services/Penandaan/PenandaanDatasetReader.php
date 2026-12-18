<?php

namespace App\Services\Penandaan;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Generator;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class PenandaanDatasetReader
{
    public const COLUMNS = [
        'no' => 'No',
        'upt' => 'UPT',
        'bulan_anggaran' => 'Bulan Anggaran',
        'kode_sampel' => 'Kode Sampel',
        'jenis' => 'Jenis',
        'tujuan_sampel' => 'Tujuan Sampel',
        'kategori_sampel' => 'Kategori Sampel',
        'bentuk_sediaan' => 'Bentuk Sediaan',
        'nama_sampel' => 'Nama Sampel',
        'nie' => 'NIE',
        'pendaftar' => 'Pendaftar',
        'tanggal_pengawasan' => 'Tanggal Pengawasan',
        'tempat_sampling' => 'Nama dan Alamat Tempat Sampling',
        'metode_pengambilan_sampel' => 'Metode Pengambilan Sampel (Online/Offline)',
        'kesimpulan_upt' => 'Kesimpulan UPT',
        'catatan_tmk_balai' => 'Catatan TMK Balai',
        'kesimpulan_pusat' => 'Kesimpulan Pusat',
        'kategori_tmk' => 'Kategori TMK',
        'catatan_tmk_pusat' => 'Catatan TMK Pusat',
        'rincian_ketidaksesuaian' => 'Rincian Ketidaksesuaian',
        'usulan_tindak_lanjut' => 'Usulan Tindak Lanjut',
        'tanggal_kirim_upt' => 'Tanggal Ka UPT Kirim ke Pusat',
        'tanggal_operator_ke_spv' => 'Tanggal Operator Pusat ke Tgl ke SPV',
        'tanggal_penyelesaian_laporan' => 'Tanggal Penyelesaian Laporan',
    ];

    private const ALIASES = [
        'NONOMOR' => 'no',
        'NOMOR' => 'no',
        'NOMORIZINEDAR' => 'nie',
        'NIENOMORIZINEDAR' => 'nie',
        'NOMORIZINEDARNIE' => 'nie',
        'METODEPENGAMBILANSAMPEL' => 'metode_pengambilan_sampel',
        'METODEPENGAMBILANSAMPLE' => 'metode_pengambilan_sampel',
        'METODEPENGAMBILANSAMPLEONLINEOFFLINE' => 'metode_pengambilan_sampel',
        'USULANTINDALLANJUT' => 'usulan_tindak_lanjut',
        'TANGGALOPERATORPUSATKESPV' => 'tanggal_operator_ke_spv',
        'TGLOPERATORPUSATKESPV' => 'tanggal_operator_ke_spv',
        'TGLKAUPTKIRIMKEPUSAT' => 'tanggal_kirim_upt',
        'TGLPENYELESAIANLAPORAN' => 'tanggal_penyelesaian_laporan',
    ];

    /** @return array<int, array<string, ?string>> */
    public function read(string $path): array
    {
        $headers = self::ALIASES;
        foreach (self::COLUMNS as $key => $label) {
            $headers[$this->normalizeHeader($label)] = $key;
        }

        $prefix = file_get_contents($path, false, null, 0, 8192);
        $tables = preg_match('/<(?:!doctype\s+html|html|table)\b/i', $prefix ?: '')
            ? $this->htmlTables($path)
            : $this->spreadsheetTables($path);

        $missing = self::COLUMNS;
        foreach ($tables as $table) {
            $mapping = null;
            $samples = [];
            foreach ($table as $line => [$cells, $mergedFrom]) {
                $candidate = [];
                $duplicates = [];
                foreach ($cells as $position => $cell) {
                    $key = $headers[$this->normalizeHeader($cell)] ?? null;
                    if ($key === null) {
                        continue;
                    }
                    if (isset($candidate[$key])) {
                        $duplicates[$key] = self::COLUMNS[$key];
                    }
                    $candidate[$key] = $position;
                }

                if (count($candidate) > count(self::COLUMNS) - count($missing)) {
                    $missing = array_diff_key(self::COLUMNS, $candidate);
                }
                if (count($candidate) === count(self::COLUMNS)) {
                    if ($duplicates !== []) {
                        throw new InvalidArgumentException('Header ganda: '.implode(', ', $duplicates).'.');
                    }
                    $mapping = $candidate;

                    continue;
                }
                if ($mapping === null) {
                    continue;
                }

                $sample = [];
                foreach ($mapping as $key => $position) {
                    $value = trim((string) ($cells[$position] ?? ''));
                    $sample[$key] = $value === '' ? null : $value;
                }
                $sample['tempat_sampling'] = $this->normalizeSamplingLocation($sample['tempat_sampling']);
                $identity = array_diff_key($sample, array_filter(
                    $mapping,
                    fn ($position) => isset($mergedFrom[$position]),
                ));
                if (ctype_digit($identity['no'] ?? '')
                    || ! in_array($identity['kode_sampel'] ?? null, [null, '-'], true)
                    || ! in_array($identity['nama_sampel'] ?? null, [null, '-'], true)
                    || ! in_array($identity['nie'] ?? null, [null, '-'], true)) {
                    $samples[$line] = $sample;
                } elseif (! isset($mergedFrom[$mapping['tempat_sampling']])
                    && ! in_array($sample['tempat_sampling'], [null, '-'], true)) {
                    $origins = [];
                    foreach (['no', 'kode_sampel'] as $key) {
                        $origin = $mergedFrom[$mapping[$key]] ?? null;
                        if ($origin !== null && ! in_array($samples[$origin][$key] ?? null, [null, '-'], true)) {
                            $origins[$origin] = $samples[$origin];
                        }
                    }
                    $previous = count($origins) === 1 ? reset($origins) : null;
                    $otherValues = array_filter(
                        array_diff_key($identity, ['tempat_sampling' => true]),
                        fn ($value) => $value !== null && $value !== '-',
                    );

                    if ($previous === null || array_diff_assoc($otherValues, $previous) !== []) {
                        throw new InvalidArgumentException(
                            "Nama dan Alamat Tempat Sampling pada baris {$line} tidak dapat dipasangkan dengan sampel. Periksa nomor atau kode sampel pada berkas.",
                        );
                    }

                    $addressParts = array_diff([$previous['tempat_sampling'], $sample['tempat_sampling']], [null, '-']);
                    $samples[array_key_first($origins)]['tempat_sampling'] = implode(' ', $addressParts);
                }
            }

            if ($samples !== []) {
                return $samples;
            }
        }

        throw new InvalidArgumentException($missing === []
            ? 'File tidak memuat baris sampel.'
            : 'Header dataset belum lengkap. Kolom yang tidak ditemukan: '.implode(', ', $missing).'.');
    }

    private function normalizeSamplingLocation(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim(preg_replace('/[\s\p{Z}]+/u', ' ', $value) ?? preg_replace('/\s+/', ' ', $value));

        return $value === '' ? null : $value;
    }

    private function normalizeHeader(?string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($value ?? ''));
    }

    private function spreadsheetTables(string $path): Generator
    {
        try {
            $workbook = IOFactory::load($path, 0, [IOFactory::READER_XLSX, IOFactory::READER_XLS]);
        } catch (SpreadsheetException $exception) {
            throw new InvalidArgumentException('File Excel atau tabel HTML SIPT tidak dapat dibaca.', previous: $exception);
        }

        try {
            foreach ($workbook->getWorksheetIterator() as $sheet) {
                yield (function () use ($sheet) {
                    $mergeStarts = [];
                    foreach ($sheet->getMergeCells() as $range) {
                        [[$column, $firstRow], [, $lastRow]] = Coordinate::rangeBoundaries($range);
                        if ($lastRow > $firstRow) {
                            $mergeStarts[$firstRow][Coordinate::stringFromColumnIndex($column)] = $lastRow;
                        }
                    }

                    $activeMerges = [];
                    foreach ($sheet->getRowIterator() as $row) {
                        $line = $row->getRowIndex();
                        $mergedFrom = [];
                        foreach ($activeMerges as $column => [$firstRow, $lastRow]) {
                            if ($line > $lastRow) {
                                unset($activeMerges[$column]);
                            } else {
                                $mergedFrom[$column] = $firstRow;
                            }
                        }
                        foreach ($mergeStarts[$line] ?? [] as $column => $lastRow) {
                            $activeMerges[$column] = [$line, $lastRow];
                        }
                        $cells = [];
                        foreach ($row->getCellIterator(iterateOnlyExistingCells: true) as $cell) {
                            $value = $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();
                            $cells[$cell->getColumn()] = is_numeric($value) && ! is_string($value)
                                ? NumberFormat::toFormattedString($value, $cell->getStyle()->getNumberFormat()->getFormatCode())
                                : (string) $value;
                        }
                        yield $line => [$cells, $mergedFrom];
                    }
                })();
            }
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    private function htmlTables(string $path): Generator
    {
        $html = file_get_contents($path);
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        foreach ($xpath->query('//table') as $table) {
            yield (function () use ($xpath, $table) {
                $spans = [];
                $rows = $xpath->query('./tr | ./thead/tr | ./tbody/tr | ./tfoot/tr', $table);
                foreach ($rows as $index => $row) {
                    $cells = [];
                    $mergedFrom = [];
                    $line = $index + 1;
                    foreach ($spans as $position => [$until, $value, $firstRow]) {
                        if ($index >= $until) {
                            unset($spans[$position]);
                        } else {
                            $cells[$position] = $value;
                            $mergedFrom[$position] = $firstRow;
                        }
                    }

                    $position = 0;
                    foreach ($xpath->query('./th | ./td', $row) as $cell) {
                        while (array_key_exists($position, $cells)) {
                            $position++;
                        }
                        foreach ($cell->getElementsByTagName('br') as $break) {
                            $break->parentNode->insertBefore($cell->ownerDocument->createTextNode("\n"), $break);
                        }
                        $value = $cell->textContent;
                        $width = $this->htmlSpan($cell, 'colspan');
                        $height = $this->htmlSpan($cell, 'rowspan');
                        for ($offset = 0; $offset < $width; $offset++, $position++) {
                            $cells[$position] = $offset === 0 ? $value : null;
                            if ($height > 1) {
                                $spans[$position] = [$index + $height, $cells[$position], $line];
                            }
                        }
                    }
                    yield $line => [$cells, $mergedFrom];
                }
            })();
        }
    }

    private function htmlSpan(DOMElement $cell, string $attribute): int
    {
        return max(1, min(1000, (int) $cell->getAttribute($attribute)));
    }
}
