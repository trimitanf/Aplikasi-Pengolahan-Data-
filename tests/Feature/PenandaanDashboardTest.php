<?php

namespace Tests\Feature;

use App\Models\DatasetPenandaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenandaanDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_aggregates_sources_and_drills_down_within_the_users_datasets(): void
    {
        $evaluator = $this->evaluator('dashboard_penandaan');
        $other = $this->evaluator('dashboard_penandaan_lain');
        $dataset = $this->dataset($evaluator);
        $this->dataset($other)->dataMentah()->create(['payload' => [
            'nama_sampel' => 'Sampel di luar akses',
            'kesimpulan_pusat' => 'TMK',
            'kategori_tmk' => 'Mayor',
        ]]);

        $dataset->dataMentah()->create(['payload' => [
            'nama_sampel' => 'Sampel dengan temuan',
            'bulan_anggaran' => 'September 2026',
            'kesimpulan_upt' => 'MK',
            'kesimpulan_pusat' => 'TMK',
            'jenis' => ' LOKAL ',
            'metode_pengambilan_sampel' => 'Online',
            'upt' => 'Balai POM di Bogor',
            'kategori_tmk' => 'Mayor',
            'rincian_ketidaksesuaian' => 'Rincian contoh',
            'usulan_tindak_lanjut' => 'Tindak lanjut contoh',
            'tanggal_pengawasan' => '07 September 2026 - 08 September 2026',
            'tanggal_kirim_upt' => '12 September 2026',
            'tanggal_operator_ke_spv' => '2026-09-14',
            'tanggal_penyelesaian_laporan' => '17/09/2026',
        ]]);
        $dataset->dataMentah()->create(['payload' => [
            'nama_sampel' => 'Sampel tanpa temuan',
            'bulan_anggaran' => '2026-09',
            'kesimpulan_upt' => 'TMK',
            'kesimpulan_pusat' => 'Memenuhi Ketentuan',
            'jenis' => 'impor',
            'metode_pengambilan_sampel' => 'Offline',
            'tanggal_pengawasan' => '08 September 2026',
            'tanggal_kirim_upt' => '13 September 2026',
            'tanggal_operator_ke_spv' => '12 September 2026',
            'tanggal_penyelesaian_laporan' => '31 September 2026',
        ]]);
        $dataset->dataMentah()->create(['payload' => ['kesimpulan_upt' => 'MK']]);

        $this->actingAs($evaluator)->get(route('penandaan.dashboard'))->assertOk()
            ->assertViewHas('summary', ['total' => 3, 'mk' => 1, 'tmk' => 1, 'unknown' => 0, 'pending' => 1, 'openReports' => 2])
            ->assertDontSee('Kesimpulan UPT dan Pusat')
            ->assertDontSee('Durasi Penyelesaian Laporan')
            ->assertViewHas('matrix', ['MK' => ['MK' => 0, 'TMK' => 1], 'TMK' => ['MK' => 1, 'TMK' => 0]])
            ->assertViewHas('trend', [
                '2026-09' => ['MK' => 1, 'TMK' => 1, 'pending' => 0, 'unknown' => 0],
                '2026-12' => ['MK' => 0, 'TMK' => 0, 'pending' => 1, 'unknown' => 0],
            ])
            ->assertViewHas('durations', fn ($values) => array_values($values)[0] === ['value' => 4.5, 'count' => 2]
                && array_values($values)[1]['count'] === 1)
            ->assertSeeInOrder(['Asal Produk', 'Lokal', 'Impor'])
            ->assertSeeInOrder(['Jumlah Pengawasan', '100,00%', 'Jumlah MK', '33,33%', 'Jumlah TMK', '33,33%'])->assertSee('Semua Tahun');

        $this->get(route('penandaan.dashboard', ['asal_produk' => 'impor']))
            ->assertOk()
            ->assertViewHas('summary', fn ($s) => $s['total'] === 1 && $s['mk'] === 1 && $s['tmk'] === 0)
            ->assertViewHas('categories', [])
            ->assertViewHas('trend', fn ($trend) => $trend['2026-09']['TMK'] === 0);
        $this->getJson(route('penandaan.dashboard', ['asal_produk' => 'lain']))
            ->assertUnprocessable()->assertJsonValidationErrors('asal_produk');

        $this->get(route('penandaan.dashboard', ['periode' => '09']))
            ->assertViewHas('summary', fn ($summary) => $summary['total'] === 2);
        $this->get(route('penandaan.dashboard', ['tahun' => 2025]))
            ->assertViewHas('summary', fn ($summary) => $summary['total'] === 0);

        $this->get(route('penandaan.dashboard', [
            'asal_produk' => 'lokal', 'periode' => '2026-09', 'metode' => 'online', 'komoditi' => 'OK',
            'upt' => 'balai pom di bogor', 'kategori_tmk' => 'mayor',
        ]))->assertOk()
            ->assertViewHas('detailTotal', 1)
            ->assertViewHas('summary', fn ($summary) => $summary['total'] === 1)
            ->assertSee('Rincian contoh')
            ->assertSee('Tindak lanjut contoh')
            ->assertDontSee('Sampel di luar akses');
    }

    public function test_cards_track_uploaded_rows_including_duplicates_and_unknown_results(): void
    {
        $user = $this->evaluator('dashboard_totals');
        $this->actingAs($user);
        $url = route('penandaan.dashboard');
        $this->get($url)->assertOk()->assertDontSee('100,00%')
            ->assertSeeInOrder(['Bulan Anggaran', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Komoditi', 'Semua Komoditi', 'Obat Bahan Alam (OBA)', 'Obat Kuasi (OK)', 'Suplemen Kesehatan (SK)'])
            ->assertViewHas('choices', fn ($choices) => array_keys($choices['komoditi']) === ['OBA', 'OK', 'SK']);
        $dataset = $this->dataset($user);
        foreach (['MK', 'Memenuhi Ketentuan', 'TMK', 'Lainnya'] as $result) {
            $dataset->dataMentah()->create(['payload' => ['kode_sampel' => '01', 'kesimpulan_pusat' => $result]]);
        }
        $this->get($url)->assertOk()
            ->assertSeeInOrder(['Jumlah Pengawasan', '100,00%', 'Jumlah MK', '50,00%', 'Jumlah TMK', '25,00%'])
            ->assertViewHas('summary', fn ($s) => $s['total'] === 4 && $s['mk'] === 2 && $s['tmk'] === 1 && $s['unknown'] === 1)
            ->assertViewHas('trend', fn ($rows) => array_sum(array_map('array_sum', $rows)) === 4)
            ->assertViewHas('categories', fn ($rows) => array_sum(array_column($rows, 'count')) === 1);
        $dataset->delete();
        $this->get($url)->assertViewHas('summary', fn ($s) => $s['total'] === 0);
    }

    public function test_rounded_mk_and_tmk_shares_never_exceed_one_hundred_percent(): void
    {
        $user = $this->evaluator('dashboard_rounding');
        $dataset = $this->dataset($user);
        foreach (range(1, 32) as $i) {
            $dataset->dataMentah()->create(['kesimpulan_pusat' => $i === 1 ? 'MK' : 'TMK']);
        }

        $this->actingAs($user)->get(route('penandaan.dashboard'))->assertOk()
            ->assertSeeInOrder(['Jumlah MK', '3,13%', 'Jumlah TMK', '96,87%'])
            ->assertDontSee('96,88%');
    }

    public function test_commodity_pies_use_filtered_counts_and_independent_denominators(): void
    {
        $user = $this->evaluator('dashboard_pies');
        foreach (['OBA' => ['MK', 'TMK', 'MK'], 'OK' => ['TMK'], 'SK' => ['MK', '-']] as $code => $results) {
            $dataset = $this->dataset($user);
            $dataset->update(['komoditi' => $code]);
            foreach ($results as $result) {
                $dataset->dataMentah()->create(['kesimpulan_pusat' => $result]);
            }
        }
        $response = $this->actingAs($user)->get(route('penandaan.dashboard'))->assertOk()
            ->assertSeeInOrder(['x-ref="pieOBA"', '66,67%', '33,33%', 'x-ref="pieOK"', '100,00%', 'x-ref="pieSK"', '50,00%'], false);
        $pies = $response->viewData('byCommodity');
        $this->assertSame([3, 1, 2], array_column($pies, 'total'));
        $this->assertSame([2, 0, 1], array_column($pies, 'mk'));
        $this->assertSame([1, 1, 0], array_column($pies, 'tmk'));
        $this->assertSame(1, $pies['SK']['other']);
        $this->get(route('penandaan.dashboard', ['komoditi' => 'OK']))->assertOk()
            ->assertSee('x-ref="pieOK"', false)->assertDontSee('x-ref="pieOBA"', false)
            ->assertViewHas('byCommodity', fn ($pies) => array_column($pies, 'total') === [0, 1, 0]);
    }

    public function test_origin_bars_use_one_scale_and_separate_denominators(): void
    {
        $user = $this->evaluator('dashboard_origin');
        $dataset = $this->dataset($user);
        foreach ([[' Lokal ', 'MK'], ['lokal', 'TMK'], ['LOKAL', 'MK'], ['Impor', '-'], ['', 'MK']] as [$origin, $result]) {
            $dataset->dataMentah()->create(['payload' => ['jenis' => $origin, 'kesimpulan_pusat' => $result]]);
        }
        $oba = $this->dataset($user);
        $oba->update(['komoditi' => 'OBA']);
        $oba->dataMentah()->create(['payload' => ['jenis' => 'Impor', 'kesimpulan_pusat' => 'TMK']]);
        $page = $this->actingAs($user)->get(route('penandaan.dashboard'))->assertOk()
            ->assertSeeInOrder(['Rincian Pengawasan Berdasarkan Asal Produk', 'Lokal', '66,67%', '33,33%', '1 baris di luar grafik'])
            ->assertViewHas('originMax', 3);
        $bars = $page->viewData('byOrigin');
        $this->assertSame(2, $bars['OK']['lokal']['mk']);
        $this->assertSame(1, $bars['OK']['impor']['other']);
        $this->assertSame(1, $bars['OBA']['impor']['tmk']);
        $this->assertSame(0, $bars['SK']['lokal']['total']);
        $this->get(route('penandaan.dashboard', ['asal_produk' => 'impor', 'komoditi' => 'OK']))
            ->assertOk()->assertViewHas('originMax', 1)
            ->assertViewHas('byOrigin', fn ($bars) => $bars['OK']['lokal']['total'] === 0 && $bars['OBA']['impor']['total'] === 0);
    }

    public function test_findings_rank_distinct_choices_per_tmk_row_and_link_to_filtered_samples(): void
    {
        $user = $this->evaluator('dashboard_findings');
        $dataset = $this->dataset($user);
        $a = 'Informasi komposisi';
        $b = 'Klaim tidak sesuai';
        foreach ([['TMK', [$a, $a, $b]], ['TMK', [$a]], ['TMK', []], ['MK', [$b]]] as $i => [$result, $items]) {
            $dataset->dataMentah()->create(['kesimpulan_pusat' => $result, 'rincian_tmk' => $items,
                'payload' => ['nama_sampel' => 'Produk uji '.$i, 'jenis' => $i ? 'Impor' : 'Lokal']]);
        }
        $this->actingAs($user)->get(route('penandaan.dashboard'))->assertOk()
            ->assertViewHas('findingTotal', 3)->assertViewHas('missingFindings', 1)
            ->assertSeeInOrder(['Rincian Temuan TMK', $a, '66,67%', $b, '33,33%']);
        $this->get(route('penandaan.dashboard', ['rincian_tmk' => $a, 'asal_produk' => 'lokal']))
            ->assertOk()->assertViewHas('detailTotal', 1)->assertViewHas('findingTotal', 2)
            ->assertSee('Produk uji 0')->assertDontSee('Produk uji 1');
    }

    public function test_all_finding_rows_are_visible_and_split_by_commodity(): void
    {
        $user = $this->evaluator('dashboard_stacked');
        $url = route('penandaan.dashboard');
        $options = \App\Models\DataMentahPenandaan::rincianTmkOptions();
        $this->actingAs($user)->get($url)->assertOk()->assertSeeText($options)
            ->assertViewHas('findingTotal', 0);
        foreach (['OBA', 'OK', 'SK'] as $code) {
            $dataset = $this->dataset($user);
            $dataset->update(['komoditi' => $code]);
            $dataset->dataMentah()->create(['kesimpulan_pusat' => 'TMK', 'rincian_tmk' => [$options[0]]]);
        }
        $page = $this->get($url)->assertOk()->assertSeeText($options)->assertViewHas('findingTotal', 3);
        $this->assertSame(['OBA' => 1, 'OK' => 1, 'SK' => 1, 'SEMUA' => 0], $page->viewData('findingBreakdown')[$options[0]]);
        $this->get(route('penandaan.dashboard', ['komoditi' => 'SK']))->assertOk()
            ->assertSeeText($options)->assertViewHas('findingTotal', 1)
            ->assertViewHas('findingBreakdown', fn ($rows) => $rows[$options[0]]['SK'] === 1 && $rows[$options[0]]['OK'] === 0);
    }

    public function test_tmk_panels_count_filtered_categories_sampling_methods_and_tie(): void
    {
        $user = $this->evaluator('dashboard_tmk_panels');
        \Illuminate\Support\Facades\DB::table('penandaan_categories')->insert([
            'alias' => 'izin tidak tersedia', 'kategori' => 'TIE',
        ]);
        $samples = [
            'OBA' => [['TMK', 'TMK Mayor', 'Online'], ['TMK', 'Mayor', 'offline'], ['MK', 'TIE', 'Online']],
            'SK' => [['TMK', 'TMK Minor', 'Offline']],
            'OK' => [['TMK', ' Izin Tidak Tersedia ', ' ONLINE '], ['TMK', '', '']],
        ];
        foreach ($samples as $commodity => $rows) {
            $dataset = $this->dataset($user);
            $dataset->update(['komoditi' => $commodity]);
            foreach ($rows as [$result, $category, $method]) {
                $dataset->dataMentah()->create([
                    'kesimpulan_pusat' => $result,
                    'payload' => ['kategori_tmk' => $category, 'metode_pengambilan_sampel' => $method],
                ]);
            }
        }

        $this->actingAs($user)->get(route('penandaan.dashboard'))->assertOk()
            ->assertSeeInOrder(['Kategori TMK', 'TMK Mayor', 'TMK Minor', 'Perolehan Sampel TMK', 'Online', 'Offline', 'Jumlah Produk TIE'])
            ->assertSee('1 sampel TMK belum memiliki kategori yang dikenali.')
            ->assertSee('1 sampel TMK belum memiliki metode Online atau Offline.')
            ->assertViewHas('tmkByCommodity', [
                'OBA' => ['total' => 2, 'mayor' => 2, 'minor' => 0, 'online' => 1, 'offline' => 1, 'tie' => 0],
                'SK' => ['total' => 1, 'mayor' => 0, 'minor' => 1, 'online' => 0, 'offline' => 1, 'tie' => 0],
                'OK' => ['total' => 2, 'mayor' => 1, 'minor' => 0, 'online' => 1, 'offline' => 0, 'tie' => 1],
            ]);

        $this->get(route('penandaan.dashboard', ['metode' => 'offline', 'komoditi' => 'OBA']))->assertOk()
            ->assertViewHas('tmkByCommodity', fn ($counts) => array_column($counts, 'total') === [1, 0, 0]
                && $counts['OBA']['online'] === 0 && $counts['OBA']['offline'] === 1
                && $counts['OK']['tie'] === 0);
    }

    private function evaluator(string $username): User
    {
        return User::create([
            'name' => $username,
            'username' => $username,
            'password' => 'password123',
            'role' => 'evaluator_penandaan',
            'is_active' => true,
        ]);
    }

    private function dataset(User $owner): DatasetPenandaan
    {
        return DatasetPenandaan::create([
            'nama_file_asli' => 'Daftar Laporan Pengawasan Penandaan OK-BALAI POM DI BOGOR.xls',
            'path_file' => 'datasets/penandaan/contoh.xls',
            'komoditi' => 'SEMUA',
            'periode_tahun' => 2026,
            'periode_bulan' => 12,
            'uploaded_by' => $owner->id,
        ]);
    }
}
