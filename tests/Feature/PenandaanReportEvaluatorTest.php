<?php

namespace Tests\Feature;

use App\Models\DatasetPenandaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PenandaanReportEvaluatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_groups_and_exports_penandaan_rows_using_the_same_filters(): void
    {
        $admin = $this->user('Admin Penandaan', 'admin_penandaan');
        $evaluator = $this->user('Evaluator Penandaan A', 'evaluator_penandaan');
        $other = $this->user('Evaluator Penandaan B', 'evaluator_penandaan');
        $adminIklan = $this->user('Admin Khusus Iklan', 'admin_iklan');
        $dataset = DatasetPenandaan::create([
            'uploaded_by' => $admin->id,
            'nama_file_asli' => 'Daftar Laporan Pengawasan Penandaan OT November.xls',
            'path_file' => 'penandaan/november.xls',
            'komoditi' => 'SEMUA',
            'periode_tahun' => 2026,
            'periode_bulan' => 11,
        ]);
        $sample = [
            'evaluator_id' => $evaluator->id,
            'upt' => 'Balai POM di Bandung',
            'waktu_pengerjaan' => '2026-12-04 14:25:10',
            'updated_at' => '2026-12-16 21:00:00',
        ];
        $dataset->dataMentah()->forceCreate($sample);
        $dataset->dataMentah()->forceCreate(array_replace($sample, ['upt' => ' Balai POM di Bandung ', 'waktu_pengerjaan' => '2026-12-03 15:00:00']));
        $dataset->dataMentah()->forceCreate(array_replace($sample, ['upt' => 'Balai POM di Bogor', 'waktu_pengerjaan' => null]));
        $dataset->dataMentah()->forceCreate(array_replace($sample, ['evaluator_id' => $other->id]));
        $dataset->dataMentah()->forceCreate(array_replace($sample, ['evaluator_id' => null]));

        foreach ([['komoditi' => 'SK'], ['periode_tahun' => 2025], ['periode_bulan' => 10]] as $changes) {
            $excludedDataset = $dataset->replicate();
            $excludedDataset->fill($changes)->save();
            $excludedDataset->dataMentah()->forceCreate($sample);
        }

        $index = 'penandaan.admin.report-evaluator.index';
        $export = 'penandaan.admin.report-evaluator.export';
        foreach ([$evaluator, $adminIklan] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route($index))->assertForbidden();
            $this->get(route($export))->assertForbidden();
        }

        $page = $this->actingAs($admin)->get(route($index))
            ->assertOk()
            ->assertSee('Rekapitulasi Pengerjaan Evaluator Berdasarkan Pembagian UPT')
            ->assertSee('Export Excel (.xlsx)')
            ->assertSee('rowspan="2"', false)
            ->assertDontSee('Admin Khusus Iklan');
        $firstGroup = $page->viewData('rekapGroups')[0];
        $this->assertSame(6, $firstGroup['total_baris']);
        $this->assertSame(['Balai POM di Bandung', 'Balai POM di Bogor'], array_column($firstGroup['upt_list'], 'nama'));
        $this->assertSame('21:00:00', $firstGroup['jam_terakhir']);

        $filters = [
            'evaluator_id' => $evaluator->id,
            'upt' => 'Balai POM di Bandung',
            'komoditi' => 'OBA',
            'tahun' => 2026,
            'bulan' => 11,
            'tanggal' => '2026-12-04',
        ];
        $filtered = $this->get(route($index, $filters))
            ->assertOk()
            ->assertSee(route($export, $filters))
            ->assertSee('04 Desember 2026')
            ->assertSee('14:25 WIB')
            ->assertSee('Reset')
            ->viewData('rekapGroups');
        $this->assertSame([$evaluator->name], array_column($filtered, 'evaluator_name'));
        $this->assertSame(1, $filtered[0]['total_baris']);
        $this->assertSame(['Balai POM di Bandung'], array_column($filtered[0]['upt_list'], 'nama'));

        $response = $this->get(route($export, $filters))->assertOk()->assertDownload();
        $file = UploadedFile::fake()->createWithContent('report.xlsx', $response->streamedContent());
        $book = IOFactory::load($file->getPathname());
        $sheet = $book->getActiveSheet();
        $this->assertSame(2, $sheet->getHighestDataRow());
        $this->assertSame([
            1, $evaluator->name, '1. Balai POM di Bandung', 1, 'Jumat, 04 Desember 2026 (14:25:10 WIB)',
        ], $sheet->rangeToArray('A2:E2', null, true, false)[0]);
        $book->disconnectWorksheets();

        $this->get(route($index, ['tanggal' => '2026-12-03', 'upt' => 'Balai POM di Bogor']))
            ->assertOk()->assertSee('Belum ada data rekapitulasi');
    }


    private function user(string $name, string $role): User
    {
        return User::create([
            'name' => $name,
            'username' => str_replace(' ', '_', strtolower($name)),
            'password' => 'password123',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
