<?php

namespace Tests\Feature;

use App\Models\DatasetPenandaan;
use App\Models\User;
use App\Services\Penandaan\PenandaanDatasetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PenandaanDatasetTest extends TestCase
{
    use RefreshDatabase;

    public function test_year_defaults_roll_over_and_upload_uses_sipt_month(): void
    {
        Storage::fake('private');
        $this->actingAs($this->createEvaluator());
        foreach ([2026, 2027] as $year) {
            $this->travelTo(now()->setDate($year, 1, 1));
            $this->get(route('penandaan.dataset.index'))->assertOk()
                ->assertDontSee('type="month"', false)
                ->assertSeeInOrder(['<select id="periode" name="periode"', 'value="all" selected>Semua Tahun</option>', 'value="'.$year.'"', 'value="'.($year - 4).'"', '</select>'], false)
                ->assertViewHas('years', fn ($years) => $years->all() === range($year, $year - 4))
                ->assertSee('Semua Tahun')->assertViewHas('filters', fn ($filters) => ! isset($filters['tahun']));
        }
        $columns = PenandaanDatasetReader::COLUMNS;
        $sample = array_combine(array_keys($columns), array_values($columns));
        $sample['bulan_anggaran'] = 'November 2026';
        $file = fn () => UploadedFile::fake()->createWithContent('sipt.xls', $this->htmlTable($columns, $sample));
        $this->post(route('penandaan.dataset.store'), ['periode' => '2027', 'file' => $file()])
            ->assertSessionHasErrors('periode');
        $this->post(route('penandaan.dataset.store'), ['periode' => 'all', 'file' => $file()])
            ->assertSessionHasNoErrors();
        $dataset = DatasetPenandaan::sole();
        $this->assertSame(2026, $dataset->periode_tahun);
        $this->assertSame(11, $dataset->periode_bulan);
        $sample['bulan_anggaran'] = 'November';
        $this->post(route('penandaan.dataset.store'), [
            'periode' => 'all',
            'file' => UploadedFile::fake()->createWithContent('sipt.xls', $this->htmlTable($columns, $sample)),
        ])->assertSessionHasErrors('periode');
        $this->travelTo(now()->setDate(2032, 1, 1));
        $this->get(route('penandaan.dataset.index'))->assertOk()
            ->assertViewHas('datasets', fn ($datasets) => $datasets->total() === 1)
            ->assertViewHas('years', fn ($years) => $years->last() === 2026);
        $this->get(route('penandaan.dataset.index', ['tahun' => '']))->assertOk()
            ->assertViewHas('datasets', fn ($datasets) => $datasets->total() === 1);
    }

    public function test_html_import_maps_reordered_headers_and_saves_evaluation_separately(): void
    {
        Storage::fake('private');
        $this->travelTo(now()->setDate(2026, 12, 14)->setTime(12, 0));
        $evaluator = $this->createEvaluator();
        $columns = array_reverse(PenandaanDatasetReader::COLUMNS, true);
        $columns['usulan_tindak_lanjut'] = 'Usulan Tindal Lanjut';
        $columns['metode_pengambilan_sampel'] = 'Metode pengambilan sample (online/offline)';
        $columns['tanggal_operator_ke_spv'] = " Tanggal Operator\nPusat ke SPV ";
        $sample = array_combine(array_keys($columns), array_values($columns));
        $sample['no'] = '001';
        $sample['kode_sampel'] = '00003452';
        $sample['metode_pengambilan_sampel'] = 'Offline';
        $sample['nie'] = '0000123';
        $sample['tanggal_operator_ke_spv'] = '10/12/2026';
        $sample['tanggal_penyelesaian_laporan'] = '11/12/2026';
        $sample['rincian_ketidaksesuaian'] = "Komposisi\nPeringatan";
        $sample['catatan_tmk_pusat'] = '<script>alert(1)</script>';

        $response = $this->actingAs($evaluator)->post(route('penandaan.dataset.store'), [
            'file' => UploadedFile::fake()->createWithContent('sipt.xls', '<table><tr><td>Periode</td></tr></table>'.$this->htmlTable($columns, $sample)),
            'periode' => '2026-11',
        ]);
        $response->assertSessionHasNoErrors();

        $dataset = DatasetPenandaan::sole();
        $row = $dataset->dataMentah()->sole();
        $response->assertRedirect(route('penandaan.dataset.show', $dataset));
        Storage::disk('private')->assertExists($dataset->path_file);
        $this->assertSamplePayload($sample, $row->payload);
        $this->assertSame(1, $dataset->jumlah_menunggu_evaluasi);
        $this->assertNull($row->waktu_evaluasi);

        $this->withSession(['login_time' => now()->copy()->setTime(11, 45, 30)->toJSON()])
            ->get(route('penandaan.dataset.show', $dataset))->assertOk()
            ->assertSee($evaluator->name)
            ->assertSee('14/12/2026 11:45:30')
            ->assertDontSee('Simpan evaluasi sampel')
            ->assertSeeInOrder(['Tanggal Pengawasan', 'Tanggal Penyelesaian Laporan', 'Hasil Evaluasi', 'Kualitas Laporan', 'Ketepatan Waktu', 'Rincian TMK', 'Evaluator', 'Waktu'])
            ->assertSee('00003452')
            ->assertSeeInOrder([
                'role="group" aria-label="Penandaan tidak lengkap / tidak sesuai"',
                'name="rincian_tmk[]" value="Informasi bentuk sediaan"',
                'name="rincian_tmk[]" value="Informasi komposisi"',
                'name="rincian_tmk[]" value="Informasi peringatan"',
                'name="rincian_tmk[]" value="Klaim tidak sesuai"',
                'name="rincian_tmk[]" value="TMK Gambar"',
            ], false)
            ->assertDontSee('name="rincian_tmk[]" value="Komposisi"', false)
            ->assertDontSee('name="rincian_tmk[]" value="Informasi tidak sesuai/tidak lengkap"', false)
            ->assertDontSee('name="rincian_tmk[]" value="Penandaan tidak lengkap / tidak sesuai"', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $route = route('penandaan.dataset.evaluation.update', [$dataset, $row]);
        $this->patchJson($route, ['rincian_tmk' => ['Komposisi', 'Informasi tidak sesuai/tidak lengkap']])
            ->assertUnprocessable()->assertJsonValidationErrors(['rincian_tmk.0', 'rincian_tmk.1']);
        $this->patchJson($route, ['hasil_evaluasi' => 2])
            ->assertOk()->assertJson(['waktu' => '14/12/2026 12:00:00']);
        $row->refresh();
        $this->assertSame(2, $row->hasil_evaluasi);
        $this->assertNull($row->evaluator_id);
        $this->assertNull($row->waktu_evaluasi);
        $this->assertSame('2026-12-14 12:00:00', $row->waktu_pengerjaan->toDateTimeString());
        $this->assertSame(1, $dataset->fresh()->jumlah_menunggu_evaluasi);

        $this->travel(7)->seconds();
        $this->patchJson($route, ['evaluator_id' => $evaluator->id])
            ->assertOk()->assertJson(['waktu' => '14/12/2026 12:00:07']);
        $this->assertSame(2, $row->fresh()->hasil_evaluasi);
        $this->patchJson($route, ['kualitas_laporan' => 1, 'ketepatan_waktu' => 2])
            ->assertOk()->assertJson(['waktu' => '14/12/2026 12:00:07']);
        $this->assertSame(0, $dataset->fresh()->jumlah_menunggu_evaluasi);
        $evaluation = [
            'hasil_evaluasi' => 2,
            'kualitas_laporan' => 1,
            'ketepatan_waktu' => 2,
            'rincian_tmk' => ['Informasi komposisi', 'Klaim tidak sesuai'],
            'evaluator_id' => $evaluator->id,
            'waktu_evaluasi' => '2000-01-01',
        ];
        $this->patch($route, $evaluation)->assertSessionHasNoErrors()->assertRedirect();
        $row->refresh();

        $this->assertSamplePayload($sample, $row->payload);
        $this->assertSame(['Informasi komposisi', 'Klaim tidak sesuai'], $row->rincian_tmk);
        $this->assertSame('2026-12-14', $row->waktu_evaluasi->toDateString());
        $this->assertSame(0, $dataset->fresh()->jumlah_menunggu_evaluasi);

        $this->travel(1)->day();
        $this->patch($route, $evaluation)->assertSessionHasNoErrors();
        $this->assertSame('2026-12-14', $row->fresh()->waktu_evaluasi->toDateString());
        $this->assertSame('2026-12-14 12:00:07', $row->fresh()->waktu_pengerjaan->toDateTimeString());
    }

    public function test_xlsx_import_preserves_formatted_identifiers_and_dates(): void
    {
        Storage::fake('private');
        $evaluator = $this->createEvaluator();
        $book = new Spreadsheet;
        $book->getActiveSheet()->setCellValue('A1', 'Metadata');
        $sheet = $book->createSheet();
        $sheet->fromArray(array_values(PenandaanDatasetReader::COLUMNS), null, 'A3');
        $sheet->setCellValue('A4', 1);
        $sheet->setCellValue('D4', 123);
        $sheet->getStyle('D4')->getNumberFormat()->setFormatCode('000000');
        $sheet->setCellValue('L4', Date::formattedPHPToExcel(2026, 12, 9));
        $sheet->getStyle('L4')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->mergeCells('A4:A5');
        $sheet->setCellValue('M4', "Toko Sehat\nJl. Melati");
        $sheet->setCellValue('M5', 'Bogor');

        ob_start();
        (new Xlsx($book))->save('php://output');
        $contents = ob_get_clean();
        $book->disconnectWorksheets();

        $this->actingAs($evaluator)->post(route('penandaan.dataset.store'), [
            'file' => UploadedFile::fake()->createWithContent('sipt.xlsx', $contents),
            'periode' => '2026-12',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $row = DatasetPenandaan::sole()->dataMentah()->sole();
        $this->assertSame(4, $row->baris_ke);
        $this->assertSame('000123', $row->sourceValue('kode_sampel'));
        $this->assertSame('2026-12-09', $row->sourceValue('tanggal_pengawasan'));
        $this->assertSame('Toko Sehat Jl. Melati Bogor', $row->sourceValue('tempat_sampling'));
    }

    public function test_html_joins_sampling_location_only_when_continuation_has_a_sample_reference(): void
    {
        Storage::fake('private');
        $columns = PenandaanDatasetReader::COLUMNS;
        $headers = '<tr><th>'.implode('</th><th>', $columns).'</th></tr>';
        $sampleRow = '<tr><td rowspan="2">1</td>'.str_repeat('<td></td>', 11)
            .'<td>Toko Sehat<br>Jl. Melati&nbsp;  No. 2</td>'.str_repeat('<td></td>', 11).'</tr>';
        $continuation = '<tr>'.str_repeat('<td></td>', 11).'<td>Bogor</td>'.str_repeat('<td></td>', 11).'</tr>';
        $nextSample = '<tr><td>2</td>'.str_repeat('<td></td>', 11).'<td>Apotek Baru</td>'.str_repeat('<td></td>', 11).'</tr>';
        $file = UploadedFile::fake()->createWithContent('sipt.xls', '<table>'.$headers.$sampleRow.$continuation.$nextSample.'</table>');

        $this->actingAs($this->createEvaluator())->post(route('penandaan.dataset.store'), [
            'file' => $file,
            'periode' => '2026-12',
        ])->assertSessionHasNoErrors();

        $rows = DatasetPenandaan::sole()->dataMentah()->orderBy('id')->get();
        $this->assertSame(['1', '2'], $rows->map(fn ($row) => $row->sourceValue('no'))->all());
        $this->assertSame('Toko Sehat Jl. Melati No. 2 Bogor', $rows[0]->sourceValue('tempat_sampling'));
        $this->assertSame('Apotek Baru', $rows[1]->sourceValue('tempat_sampling'));

        $unlinked = '<td></td>';
        $file = UploadedFile::fake()->createWithContent('sipt.xls', '<table>'.$headers
            .str_replace(' rowspan="2"', '', $sampleRow)
            .str_replace('<tr>', '<tr>'.$unlinked, $continuation).$nextSample.'</table>');
        $this->post(route('penandaan.dataset.store'), [
            'file' => $file,
            'periode' => '2026-12',
        ])->assertSessionHasErrors(['file' => 'Nama dan Alamat Tempat Sampling pada baris 3 tidak dapat dipasangkan dengan sampel. Periksa nomor atau kode sampel pada berkas.']);

        $this->assertDatabaseCount('datasets_penandaan', 1);
        $this->assertDatabaseCount('data_mentah_penandaan', 2);
    }

    public function test_missing_header_rejects_upload_before_any_data_is_stored(): void
    {
        Storage::fake('private');
        $evaluator = $this->createEvaluator();
        $columns = PenandaanDatasetReader::COLUMNS;
        unset($columns['nie']);

        $this->actingAs($evaluator)->post(route('penandaan.dataset.store'), [
            'file' => UploadedFile::fake()->createWithContent('sipt.html', $this->htmlTable($columns, $columns)),
            'periode' => '2026-12',
        ])->assertSessionHasErrors(['file' => 'Header dataset belum lengkap. Kolom yang tidak ditemukan: NIE.']);

        $this->assertDatabaseEmpty('datasets_penandaan');
        $this->assertDatabaseEmpty('data_mentah_penandaan');
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_admin_filters_and_exports_penandaan_using_the_same_column_order(): void
    {
        Storage::fake('private');
        $admin = User::create([
            'name' => 'Admin Penandaan',
            'username' => 'admin_dataset_penandaan',
            'password' => 'password123',
            'role' => 'admin_penandaan',
            'is_active' => true,
        ]);
        $columns = PenandaanDatasetReader::COLUMNS;
        $sample = array_replace(array_fill_keys(array_keys($columns), ''), [
            'no' => '1',
            'upt' => 'Balai POM di Bogor',
            'kode_sampel' => '000078',
            'nama_sampel' => '=LITERAL()',
            'nie' => '000020',
        ]);
        $this->actingAs($admin)->post(route('penandaan.dataset.store'), [
            'file' => UploadedFile::fake()->createWithContent('penandaan-ok.xls', $this->htmlTable($columns, $sample)),
            'periode' => '2026-12',
            'komoditi' => 'OK',
        ])->assertSessionHasNoErrors();
        $dataset = DatasetPenandaan::sole();
        $this->assertSame('OK', $dataset->komoditi);
        $dataset->dataMentah()->create([
            'upt' => 'Balai POM di Bandung',
            'nama_produk' => 'Sampel Kedua',
            'waktu_evaluasi' => today(),
        ]);

        $this->get(route('penandaan.dataset.index', ['komoditi' => 'OK']))
            ->assertOk()->assertSee('penandaan-ok.xls')->assertSee('Riwayat Dataset Terdaftar');
        $this->get(route('penandaan.dataset.index', ['komoditi' => 'SK']))
            ->assertOk()->assertDontSee('penandaan-ok.xls');
        $this->get(route('penandaan.dataset.show', ['dataset' => $dataset, 'cari' => '000078']))
            ->assertOk()->assertSee('000078')->assertDontSee('Sampel Kedua');
        $this->get(route('penandaan.dataset.show', ['dataset' => $dataset, 'tab' => 'selesai']))
            ->assertOk()->assertSee('Sampel Kedua')->assertDontSee('000078');

        $response = $this->get(route('penandaan.dataset.export', ['dataset' => $dataset, 'sembunyikan_selesai' => '1']));
        $response->assertOk()->assertDownload("penandaan-{$dataset->id}.xlsx");
        $file = UploadedFile::fake()->createWithContent('hasil.xlsx', $response->streamedContent());
        $book = IOFactory::load($file->getPathname());
        $sheet = $book->getActiveSheet();
        $this->assertSame([
            ...array_values($columns), 'Hasil Evaluasi', 'Kualitas Laporan', 'Ketepatan Waktu', 'Rincian TMK', 'Evaluator', 'Waktu',
        ], $sheet->rangeToArray('A1:AD1')[0]);
        $this->assertSame('000078', $sheet->getCell('D2')->getValue());
        $this->assertSame('000020', $sheet->getCell('J2')->getValue());
        $this->assertSame('=LITERAL()', $sheet->getCell('I2')->getValue());
        $this->assertFalse($sheet->getCell('I2')->isFormula());
        $this->assertSame(2, $sheet->getHighestDataRow());
        $book->disconnectWorksheets();
    }

    public function test_dataset_trash_action_requires_edit_access_and_keeps_the_original_file(): void
    {
        Storage::fake('private');
        $owner = $this->createEvaluator();
        $other = User::create([
            'name' => 'Evaluator Lain',
            'username' => 'evaluator_lain_penandaan',
            'password' => 'password123',
            'role' => 'evaluator_penandaan',
            'is_active' => true,
        ]);
        $dataset = DatasetPenandaan::create([
            'nama_file_asli' => 'sipt-penandaan.xls',
            'path_file' => 'datasets/penandaan/sipt.xls',
            'periode_tahun' => 2026,
            'periode_bulan' => 12,
            'uploaded_by' => $owner->id,
        ]);
        $row = $dataset->dataMentah()->create(['baris_ke' => 2]);
        Storage::disk('private')->put($dataset->path_file, 'SIPT');

        $url = route('penandaan.dataset.destroy', $dataset);
        $this->actingAs($other)->delete($url)->assertForbidden();
        $this->assertNotSoftDeleted($dataset);

        $this->actingAs($owner)->get(route('penandaan.dataset.index'))->assertOk()
            ->assertSee(route('penandaan.dataset.show', $dataset))
            ->assertSee('Hapus dataset sipt-penandaan.xls')
            ->assertDontSee('Buka Tabel');
        $this->delete($url)->assertRedirect(route('penandaan.dataset.index'));
        $this->assertSoftDeleted($dataset);
        $this->assertSoftDeleted($row);
        Storage::disk('private')->assertExists($dataset->path_file);
    }

    public function test_apply_evaluation_copies_values_to_the_selected_page(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14)->setTime(12, 30));
        $evaluator = $this->createEvaluator();
        $dataset = DatasetPenandaan::create([
            'nama_file_asli' => 'penandaan.xls',
            'path_file' => 'datasets/penandaan/sipt.xls',
            'periode_tahun' => 2026,
            'periode_bulan' => 12,
            'uploaded_by' => $evaluator->id,
            'jumlah_baris' => 4,
            'jumlah_menunggu_evaluasi' => 4,
        ]);
        $source = $dataset->dataMentah()->create([
            'hasil_evaluasi' => 2,
            'kualitas_laporan' => 1,
            'ketepatan_waktu' => 2,
            'rincian_tmk' => ['Informasi peringatan', 'TMK Gambar'],
        ]);
        $target = $dataset->dataMentah()->create([
            'evaluator_id' => $evaluator->id,
        ]);
        $legacyTarget = $dataset->dataMentah()->create(['rincian_tmk' => ['Lainnya']]);
        $outsidePage = $dataset->dataMentah()->create(['hasil_evaluasi' => 1]);
        $otherDataset = $dataset->replicate();
        $otherDataset->save();
        $foreign = $otherDataset->dataMentah()->create(['hasil_evaluasi' => 1]);
        $rowIds = [$source->id, $target->id, $legacyTarget->id];

        $this->actingAs($evaluator)->get(route('penandaan.dataset.show', $dataset))
            ->assertOk()
            ->assertSee('Terapkan Semua')
            ->assertSee('aria-label="Terapkan evaluator ke semua baris di halaman ini"', false)
            ->assertDontSee('Terapkan pilihan ini ke')
            ->assertSee('name="row_ids[]"', false)
            ->assertDontSee('Rincian tersimpan sebelumnya')
            ->assertDontSee('name="rincian_tmk[]" value="Lainnya"', false);
        $url = route('penandaan.dataset.evaluation.apply', $dataset);
        foreach (['hasil_evaluasi', 'kualitas_laporan', 'ketepatan_waktu'] as $field) {
            $this->patch($url, ['pilihan' => "{$source->id}:{$field}", 'row_ids' => $rowIds])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($source->{$field}, $target->refresh()->{$field});
            $this->assertSame($source->{$field}, $legacyTarget->refresh()->{$field});
        }
        $this->patch($url, ['pilihan' => "{$legacyTarget->id}:rincian_tmk", 'row_ids' => $rowIds])
            ->assertSessionHasErrors('pilihan');
        $this->assertSame(['Lainnya'], $legacyTarget->fresh()->rincian_tmk);

        $this->patch($url, ['pilihan' => "{$source->id}:rincian_tmk", 'row_ids' => $rowIds])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Pilihan diterapkan pada 1 baris.');
        $this->assertSame(['Lainnya'], $legacyTarget->fresh()->rincian_tmk);
        $this->patch($url, ['mode' => 'overwrite', 'pilihan' => "{$source->id}:rincian_tmk", 'row_ids' => $rowIds])
            ->assertSessionHas('success', 'Pilihan diterapkan pada 1 baris.');

        $target->refresh();
        $this->assertSame(['Informasi peringatan', 'TMK Gambar'], $target->rincian_tmk);
        $this->assertSame($source->rincian_tmk, $legacyTarget->fresh()->rincian_tmk);
        $this->assertSame('2026-12-14 12:30:00', $target->waktu_pengerjaan->toDateTimeString());
        $this->assertSame($evaluator->id, $target->evaluator_id);
        $this->assertSame(3, $dataset->fresh()->jumlah_menunggu_evaluasi);
        $this->assertSame(1, $outsidePage->fresh()->hasil_evaluasi);

        $evaluatorChoice = ['mode' => 'overwrite', 'pilihan' => "{$source->id}:evaluator_id", 'row_ids' => $rowIds];
        $this->patch($url, $evaluatorChoice)->assertSessionHasErrors('pilihan');

        $assignedEvaluator = $evaluator->replicate();
        $assignedEvaluator->username = 'evaluator_baru';
        $assignedEvaluator->save();
        $this->patchJson(route('penandaan.dataset.evaluation.update', [$dataset, $source]), [
            'evaluator_id' => $assignedEvaluator->id,
        ])->assertOk();

        $this->patch($url, $evaluatorChoice)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Pilihan diterapkan pada 2 baris.');
        $this->assertSame($assignedEvaluator->id, $target->fresh()->evaluator_id);
        $this->assertSame($assignedEvaluator->id, $legacyTarget->fresh()->evaluator_id);
        $this->assertNull($outsidePage->fresh()->evaluator_id);
        $this->assertSame(1, $dataset->fresh()->jumlah_menunggu_evaluasi);

        $this->actingAs($assignedEvaluator)->get(route('penandaan.dataset.index'))->assertOk()->assertSee('Tugas saya dari');
        $this->get(route('penandaan.dataset.show', $dataset))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 3);
        $update = fn ($row) => route('penandaan.dataset.evaluation.update', [$dataset, $row]);
        $this->patchJson($update($target), ['hasil_evaluasi' => 1])->assertOk()->assertJson(['selesai' => true]);
        $this->patchJson($update($outsidePage), ['hasil_evaluasi' => 2])->assertForbidden();
        $this->patchJson($update($target), ['evaluator_id' => null])->assertForbidden();
        $this->get(route('penandaan.dataset.export', $dataset))->assertForbidden();
        $this->actingAs($evaluator);
        $assignedEvaluator->update(['is_active' => false]);
        $this->patch($url, [...$evaluatorChoice, 'row_ids' => [$source->id, $outsidePage->id]])
            ->assertSessionHasErrors('pilihan');
        $this->assertNull($outsidePage->fresh()->evaluator_id);

        $this->patch($url, ['pilihan' => "{$source->id}:hasil_evaluasi", 'row_ids' => [$source->id, $foreign->id]])
            ->assertSessionHasErrors('pilihan');
        $this->assertSame(1, $foreign->fresh()->hasil_evaluasi);
    }

    public function test_standardized_view_only_converts_the_three_evaluation_columns_to_binary_numbers(): void
    {
        $evaluator = $this->createEvaluator();
        $dataset = DatasetPenandaan::create([
            'nama_file_asli' => 'sipt-penandaan.xls',
            'path_file' => 'datasets/penandaan/sipt.xls',
            'periode_tahun' => 2026,
            'periode_bulan' => 11,
            'uploaded_by' => $evaluator->id,
        ]);
        $first = $dataset->dataMentah()->create([
            'payload' => [
                'kode_sampel' => '000023',
                'jenis' => 'lokal',
                'kesimpulan_pusat' => 'TMK',
                'rincian_ketidaksesuaian' => 'Uraian dari SIPT',
            ],
            'hasil_evaluasi' => 1,
            'kualitas_laporan' => 1,
            'ketepatan_waktu' => 1,
            'rincian_tmk' => ['Informasi komposisi'],
            'evaluator_id' => $evaluator->id,
        ]);
        $second = $dataset->dataMentah()->create([
            'upt' => 'Balai POM di Bandung',
            'nama_produk' => 'Sampel Kedua',
            'hasil_evaluasi' => 2,
            'kualitas_laporan' => 2,
            'ketepatan_waktu' => 2,
        ]);
        $dataset->dataMentah()->create();

        $other = $evaluator->replicate();
        $other->username = 'evaluasi_penandaan_lain';
        $other->save();
        $otherDataset = $dataset->replicate();
        $otherDataset->uploaded_by = $other->id;
        $otherDataset->nama_file_asli = 'dataset-di-luar-akses.xls';
        $otherDataset->save();
        $otherDataset->dataMentah()->create(['hasil_evaluasi' => 1]);

        $url = route('penandaan.standarisasi.index', ['dataset' => $dataset->id]);
        $page = $this->actingAs($evaluator)->get($url)
            ->assertOk()
            ->assertSee('000023')
            ->assertSee('lokal')
            ->assertSee('Uraian dari SIPT')
            ->assertSee('Informasi komposisi')
            ->assertSee($evaluator->name)
            ->assertSee('>0</td>', false)
            ->assertDontSee('dataset-di-luar-akses.xls');

        $this->assertSame([
            ['hasil_evaluasi' => 1, 'kualitas_laporan' => 1, 'ketepatan_waktu' => 1],
            ['hasil_evaluasi' => 0, 'kualitas_laporan' => 0, 'ketepatan_waktu' => 0],
            ['hasil_evaluasi' => null, 'kualitas_laporan' => null, 'ketepatan_waktu' => null],
        ], $page->viewData('rows')->getCollection()->pluck('evaluation')->all());
        $this->assertSame(2, $second->fresh()->hasil_evaluasi);
        $this->assertSame(2, $second->fresh()->kualitas_laporan);
        $this->assertSame(2, $second->fresh()->ketepatan_waktu);

        $filters = ['dataset' => $dataset->id, 'upt' => 'Balai POM di Bandung', 'cari' => 'Sampel', 'per_page' => 100];
        $filtered = $this->get(route('penandaan.standarisasi.index', $filters))
            ->assertOk()
            ->assertSee('Sampel Kedua')
            ->assertSee('Ekspor Excel (.xlsx)')
            ->assertDontSee('000023')
            ->assertViewHas('totalRows', 3)
            ->assertViewHas('standardizedRows', 2);
        $this->assertSame(100, $filtered->viewData('rows')->perPage());
        $this->assertSame(1, $filtered->viewData('rows')->total());

        $export = $this->get(route('penandaan.dataset.export', [
            'dataset' => $dataset->id,
            'standarisasi' => 1,
            'upt' => $filters['upt'],
            'cari' => $filters['cari'],
        ]))->assertOk()->assertDownload("penandaan-terstandarisasi-{$dataset->id}.xlsx");
        $file = UploadedFile::fake()->createWithContent('hasil.xlsx', $export->streamedContent());
        $book = IOFactory::load($file->getPathname());
        $sheet = $book->getActiveSheet();
        $firstEvaluationColumn = count(PenandaanDatasetReader::COLUMNS) + 1;
        $this->assertSame(0, $sheet->getCell([$firstEvaluationColumn, 2])->getValue());
        $this->assertSame(2, $sheet->getHighestDataRow());
        $book->disconnectWorksheets();

        $this->patchJson(route('penandaan.dataset.evaluation.update', [$dataset, $first]), [
            'hasil_evaluasi' => 2,
            'ketepatan_waktu' => null,
        ])->assertOk();
        $this->assertSame(
            ['hasil_evaluasi' => 0, 'kualitas_laporan' => 1, 'ketepatan_waktu' => null],
            $this->get($url)->assertOk()->viewData('rows')->first()['evaluation'],
        );

        $this->get(route('penandaan.dataset.show', $dataset))->assertOk()->assertSee($url);
        $this->get(route('penandaan.standarisasi.index', ['dataset' => $otherDataset->id]))->assertForbidden();
    }

    private function assertSamplePayload(array $expected, array $actual): void
    {
        // MySQL may reorder JSON object keys. Keep values and their types exact.
        ksort($expected);
        ksort($actual);
        $this->assertSame($expected, $actual);
    }

    private function createEvaluator(): User
    {
        return User::create([
            'name' => 'Evaluator Penandaan',
            'username' => 'evaluasi_penandaan',
            'password' => 'password123',
            'role' => 'evaluator_penandaan',
            'is_active' => true,
        ]);
    }

    private function htmlTable(array $columns, array $sample): string
    {
        return '<table><tr><th>'.implode('</th><th>', array_map('e', $columns)).'</th></tr>'
            .'<tr><td>'.implode('</td><td>', array_map(fn ($value) => str_replace("\n", '<br>', e($value)), $sample)).'</td></tr></table>';
    }
}
