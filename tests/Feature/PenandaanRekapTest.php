<?php

namespace Tests\Feature;

use App\Models\DatasetPenandaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PenandaanRekapTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_and_workbook_count_reviewed_samples_and_findings_over_the_same_report_period(): void
    {
        $admin = $this->user('admin_penandaan');
        $october = $this->dataset($admin, 10, 'OT');
        $this->sample($october, '01', 'lokal', 'MK');
        $this->sample($october, '02', 'lokal', 'MK');

        $november = $this->dataset($admin, 11, 'SEMUA', 'Daftar Laporan Pengawasan Penandaan OBA.xls');
        $this->sample($november, '02', 'lokal', 'TMK (Tidak Memenuhi Ketentuan)', [
            'Informasi komposisi', 'Informasi peringatan', 'Klaim tidak sesuai', 'Informasi komposisi',
        ]);
        $this->sample($november, '03', 'impor', 'MK', ['Klaim tidak sesuai']);
        $this->sample($november, '04', 'Impor', 'TMK', ['Penandaan tidak lengkap / tidak sesuai']);
        $this->sample($november, '05', 'lokal', '-');
        $this->sample($november, '06', '-', 'MK');
        $this->sample($this->dataset($admin, 12, 'OBA'), '07', 'lokal', 'TMK', ['NIE Lama']);

        $sk = $this->dataset($admin, 11, 'SK');
        $this->sample($sk, '02', 'lokal', 'TMK', ['TMK Gambar']);

        $ok = $this->dataset($admin, 11, 'OK');
        $this->sample($ok, '08', 'impor', 'MK');

        $filters = ['tahun' => 2026, 'bulan_awal' => 10, 'bulan_akhir' => 11];
        $page = $this->actingAs($admin)->get(route('penandaan.rekap.index', $filters))
            ->assertOk()
            ->assertSee('Periode laporan Oktober - November 2026')
            ->assertSee('Rekap Penandaan')
            ->assertDontSee('Rekap Penandaan (OBA')
            ->assertDontSee('Rumus dan Dasar Perhitungan')
            ->assertDontSee('% Temuan = jumlah temuan pada baris tersebut')
            ->assertSee('1 sampel TMK belum memiliki pilihan Rincian TMK')
            ->assertSee('1 sampel dengan Kesimpulan Pusat kosong')
            ->assertSee('1 sampel tanpa Jenis Lokal atau Impor')
            ->assertSee(route('penandaan.rekap.export', $filters));

        $tables = $page->viewData('tables');
        $oba = $tables['OBA'];
        $this->assertSame([4, 2, 2], array_column($oba['summary'], 'total'));
        $this->assertSame([2, 1, 1], array_column($oba['summary'], 'mk'));
        $this->assertSame([2, 1, 1], array_column($oba['summary'], 'tmk'));
        $this->assertSame(0.5, $oba['summary'][0]['tmk_rate']);
        $details = collect($oba['details'])->keyBy('label');
        $this->assertSame(3, $details['Total Temuan']['count']);
        $this->assertSame(2, $details['Penandaan tidak lengkap / tidak sesuai']['count']);
        $this->assertEqualsWithDelta(2 / 3, $details['Penandaan tidak lengkap / tidak sesuai']['rate'], 0.000001);
        $this->assertSame(1, $details['Klaim tidak sesuai']['count']);
        $this->assertSame(0, $details['NIE Lama']['count']);
        $this->assertSame(1, $tables['SK']['summary'][0]['tmk']);
        $this->assertSame(1, $tables['OK']['summary'][0]['mk']);

        $response = $this->get(route('penandaan.rekap.export', $filters))
            ->assertOk()->assertDownload('Rekap_Penandaan_2026_10-11.xlsx');
        $file = UploadedFile::fake()->createWithContent('rekap.xlsx', $response->streamedContent());
        $workbook = IOFactory::load($file->getPathname());
        try {
            $this->assertSame(['Rekap Penandaan'], $workbook->getSheetNames());
            $sheet = $workbook->getActiveSheet();
            $this->assertSame('Rekap Data Pengawasan Penandaan', $sheet->getCell('A1')->getValue());
            $this->assertSame('Periode laporan Oktober - November 2026', $sheet->getCell('A2')->getValue());
            $this->assertContains('A1:W1', $sheet->getMergeCells());
            $this->assertContains('A2:W2', $sheet->getMergeCells());
            $this->assertSame('center', $sheet->getStyle('A1')->getAlignment()->getHorizontal());
            $this->assertSame('center', $sheet->getStyle('A2')->getAlignment()->getHorizontal());

            $first = 5 + count($page->viewData('notes')) + 7 + count($page->viewData('monthly'));
            $total = $first + 1;
            $detail = $first + 6;
            $this->assertSame('Obat Bahan Alam (OBA)', $sheet->getCell("A{$first}")->getValue());
            $this->assertSame('Suplemen Kesehatan (SK)', $sheet->getCell("I{$first}")->getValue());
            $this->assertSame('Obat Kuasi (OK)', $sheet->getCell("Q{$first}")->getValue());
            $this->assertSame('A3', $sheet->getFreezePane());
            $this->assertSame(75, $sheet->getSheetView()->getZoomScale());
            $this->assertFalse($sheet->getShowGridlines());
            $this->assertSame('landscape', $sheet->getPageSetup()->getOrientation());
            $this->assertSame(1, $sheet->getPageSetup()->getFitToWidth());
            $this->assertSame(0, $sheet->getPageSetup()->getFitToHeight());
            $this->assertSame([1, 2], $sheet->getPageSetup()->getRowsToRepeatAtTop());
            $this->assertSame('Jumlah Diawasi', $sheet->getCell("C{$first}")->getValue());
            $this->assertSame('Rincian berdasarkan asal produk', $sheet->getCell('A'.($first + 2))->getValue());
            $this->assertSame('#,##0', $sheet->getStyle("C{$total}")->getNumberFormat()->getFormatCode());
            $this->assertTrue($sheet->getStyle("A{$total}")->getFont()->getBold());
            $this->assertSame('FFF59D', $sheet->getStyle("C{$total}")->getFill()->getStartColor()->getRGB());
            $this->assertSame('thin', $sheet->getStyle("C{$total}")->getBorders()->getLeft()->getBorderStyle());
            $this->assertSame("=D{$total}+F{$total}", $sheet->getCell("C{$total}")->getValue());
            $this->assertEquals(4, $sheet->getCell("C{$total}")->getCalculatedValue());
            $this->assertTrue($sheet->getCell("G{$total}")->isFormula());
            $this->assertEquals(0.5, $sheet->getCell("G{$total}")->getCalculatedValue());
            $this->assertSame('', $sheet->getCell('W'.($total + 2))->getCalculatedValue());
            $this->assertSame('0.00%', $sheet->getStyle("G{$total}")->getNumberFormat()->getFormatCode());
            $this->assertSame('Uraian TMK', $sheet->getCell('A'.($detail - 1))->getValue());
            $this->assertTrue($sheet->getCell("E{$detail}")->isFormula());
            $this->assertEquals(2, $sheet->getCell("E{$detail}")->getCalculatedValue());
            $this->assertTrue($sheet->getCell("F{$detail}")->isFormula());
            $this->assertEqualsWithDelta(2 / 3, $sheet->getCell("F{$detail}")->getCalculatedValue(), 0.000001);
            $this->assertSame('', $sheet->getCell("V{$detail}")->getCalculatedValue());
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    public function test_report_defaults_to_all_visible_years_and_validates_the_range(): void
    {
        $evaluator = $this->user('evaluator_penandaan');
        $other = $this->user('admin_penandaan');
        $this->sample($this->dataset($other, 12, 'OBA'), '01', 'lokal', 'TMK');
        $this->sample($this->dataset($evaluator, 11, 'OBA'), '02', 'lokal', 'MK');

        $older = $this->dataset($evaluator, 11, 'OBA');
        $older->update(['periode_tahun' => 2025]);
        $this->sample($older, '02', 'lokal', 'MK');
        $page = $this->actingAs($evaluator)->get(route('penandaan.rekap.index'))->assertOk()->assertSee('Semua Tahun');
        $this->assertSame(['tahun' => null, 'bulan_awal' => 1, 'bulan_akhir' => 11], $page->viewData('filters'));
        $this->assertSame(2, $page->viewData('tables')['OBA']['summary'][0]['total']);
        $this->get(route('penandaan.rekap.export'))->assertDownload('Rekap_Penandaan_Semua_Tahun_01-11.xlsx');
        $this->get(route('penandaan.rekap.index', ['tahun' => 2026]))
            ->assertViewHas('tables', fn ($tables) => $tables['OBA']['summary'][0]['total'] === 1);

        $this->get(route('penandaan.rekap.index', ['tahun' => 2027, 'bulan_awal' => 2, 'bulan_akhir' => 2]))
            ->assertOk()->assertSee('Periode laporan Februari 2027');

        $this->getJson(route('penandaan.rekap.export', ['bulan_awal' => 12, 'bulan_akhir' => 11]))
            ->assertUnprocessable()->assertJsonValidationErrors('bulan_akhir');

        $iklan = $this->user('evaluator');
        $this->actingAs($iklan)->get(route('penandaan.rekap.export'))->assertForbidden();
    }

    public function test_monthly_tables_group_tmk_by_report_month_commodity_category_method_and_tie(): void
    {
        $admin = $this->user('admin_penandaan');
        $october = $this->dataset($admin, 10, 'OBA');
        $oba = $this->dataset($admin, 11, 'OBA');
        $sk = $this->dataset($admin, 11, 'SK');
        $ok = $this->dataset($admin, 11, 'OK');

        $fixtures = [
            [$october, '01', 'lokal', 'TMK', 'Minor', 'Offline'],
            [$oba, '02', 'lokal', 'TMK', 'Mayor', 'Offline'],
            [$oba, '02', 'lokal', 'TMK', ' TIE (Inwas) ', ' ONLINE '],
            [$oba, '03', 'impor', 'TMK', 'Kritis', 'offline'],
            [$oba, '04', 'lokal', 'MK', 'TIE', 'Online'],
            [$sk, '05', '-', 'TMK', 'Produk Tanpa Izin Edar (TIE)', 'Online'],
            [$sk, '06', 'lokal', 'TMK', 'TMK Minor', 'Offline'],
            [$ok, '07', 'lokal', 'TMK', 'Mayor', ''],
            [$ok, '08', 'lokal', 'TMK', '', 'Online'],
            [$this->dataset($admin, 12, 'OBA'), '09', 'lokal', 'TMK', 'TIE', 'Online'],
        ];
        foreach ($fixtures as [$dataset, $code, $origin, $result, $category, $method]) {
            $this->sample($dataset, $code, $origin, $result, metadata: [
                'kategori_tmk' => $category,
                'metode_pengambilan_sampel' => $method,
            ]);
        }

        $filters = ['tahun' => 2026, 'bulan_awal' => 10, 'bulan_akhir' => 11];
        $page = $this->actingAs($admin)->get(route('penandaan.rekap.index', $filters))
            ->assertOk()
            ->assertSeeInOrder(['Kategori TMK', 'TMK Mayor', 'TMK Minor', 'Perolehan Sampel TMK', 'Online', 'Offline', 'Jumlah Produk TIE']);

        $months = $page->viewData('monthly');
        $this->assertSame([10, 11], array_keys($months));
        $this->assertSame(['mayor' => 0, 'minor' => 1, 'online' => 0, 'offline' => 1, 'tie' => 0], $months[10]['OBA']);
        $this->assertSame([
            'OBA' => ['mayor' => 2, 'minor' => 0, 'online' => 1, 'offline' => 1, 'tie' => 1],
            'SK' => ['mayor' => 1, 'minor' => 1, 'online' => 1, 'offline' => 1, 'tie' => 1],
            'OK' => ['mayor' => 1, 'minor' => 0, 'online' => 1, 'offline' => 0, 'tie' => 0],
        ], $months[11]);
        $this->assertSame([
            'OBA' => ['mayor' => 2, 'minor' => 1, 'online' => 1, 'offline' => 2, 'tie' => 1],
            'SK' => ['mayor' => 1, 'minor' => 1, 'online' => 1, 'offline' => 1, 'tie' => 1],
            'OK' => ['mayor' => 1, 'minor' => 0, 'online' => 1, 'offline' => 0, 'tie' => 0],
        ], $page->viewData('monthlyTotals'));
        $this->assertSame(3, substr_count($page->getContent(), '<tfoot class="bg-[#FFF9C4] font-bold text-gray-900">'));

        $response = $this->get(route('penandaan.rekap.export', $filters))->assertOk();
        $file = UploadedFile::fake()->createWithContent('rekap-bulanan.xlsx', $response->streamedContent());
        $workbook = IOFactory::load($file->getPathname());
        try {
            $sheet = $workbook->getActiveSheet();
            $first = 5 + count($page->viewData('notes'));
            $monthlyStart = $first + 2;
            $header = $monthlyStart + 1;
            $november = $monthlyStart + 4;
            $this->assertSame('A1:W'.$sheet->getHighestRow(), $sheet->getPageSetup()->getPrintArea());
            $total = $november + 1;
            $this->assertSame('Obat Bahan Alam (OBA)', $sheet->getCell('A'.($total + 2))->getValue());
            $this->assertSame('Rekap Bulanan', $sheet->getCell('A'.($monthlyStart - 2))->getValue());
            $this->assertSame('Kategori TMK', $sheet->getCell("A{$monthlyStart}")->getValue());
            $this->assertSame('Perolehan Sampel TMK', $sheet->getCell("I{$monthlyStart}")->getValue());
            $this->assertSame('Jumlah Produk TIE', $sheet->getCell("Q{$monthlyStart}")->getValue());
            $this->assertContains("B{$header}:C{$header}", $sheet->getMergeCells());
            $this->assertContains("D{$header}:E{$header}", $sheet->getMergeCells());
            $this->assertContains("N{$header}:O{$header}", $sheet->getMergeCells());
            $this->assertSame(['Bulan', 'OBA', null, 'SK', null, 'OK', null], $sheet->rangeToArray("Q{$header}:W{$header}", formatData: false)[0]);
            $this->assertSame('#,##0', $sheet->getStyle("B{$november}")->getNumberFormat()->getFormatCode());
            $this->assertSame(['November', 2, 0, 1, 1, 1, 0], $sheet->rangeToArray("A{$november}:G{$november}", formatData: false)[0]);
            $this->assertSame(['November', 1, 1, 1, 1, 1, 0], $sheet->rangeToArray("I{$november}:O{$november}", formatData: false)[0]);
            $this->assertSame(['November', 1, null, 1, null, 0, null], $sheet->rangeToArray("Q{$november}:W{$november}", formatData: false)[0]);
            $this->assertTrue($sheet->getCell("B{$total}")->isFormula());
            $this->assertSame(['Total', 2, 1, 1, 1, 1, 0], $sheet->rangeToArray("A{$total}:G{$total}", formatData: false)[0]);
            $this->assertSame(['Total', 1, 2, 1, 1, 1, 0], $sheet->rangeToArray("I{$total}:O{$total}", formatData: false)[0]);
            $this->assertSame(['Total', 1, null, 1, null, 0, null], $sheet->rangeToArray("Q{$total}:W{$total}", formatData: false)[0]);
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => $role,
            'username' => $role,
            'password' => 'password123',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function dataset(User $user, int $month, string $commodity, string $filename = 'sipt.xls'): DatasetPenandaan
    {
        return DatasetPenandaan::create([
            'nama_file_asli' => $filename,
            'path_file' => 'datasets/penandaan/sipt.xls',
            'periode_tahun' => 2026,
            'periode_bulan' => $month,
            'uploaded_by' => $user->id,
            'komoditi' => $commodity,
        ]);
    }

    private function sample(DatasetPenandaan $dataset, string $code, string $origin, string $result, array $details = [], array $metadata = []): void
    {
        $dataset->dataMentah()->create([
            'payload' => [
                'kode_sampel' => $code,
                'bulan_anggaran' => 'Desember 2026',
                'jenis' => $origin,
                'kesimpulan_upt' => 'MK',
                'kesimpulan_pusat' => $result,
                ...$metadata,
            ],
            'rincian_tmk' => $details,
        ]);
    }
}
