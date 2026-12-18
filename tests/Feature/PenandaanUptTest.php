<?php

namespace Tests\Feature;

use App\Models\DatasetPenandaan;
use App\Models\Upt;
use App\Models\User;
use Database\Seeders\UptSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenandaanUptTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_upt_filters_offer_the_master_even_before_samples_are_uploaded(): void
    {
        $this->seed(UptSeeder::class);
        $admin = $this->user('admin_penandaan');
        $this->actingAs($admin);
        $dataset = $this->dataset($admin);
        $names = Upt::pluck('nama')->all();
        $this->assertCount(83, $names);

        foreach ($this->pages($dataset) as $page) {
            $response = $this->get($page)->assertOk();
            $this->assertEqualsCanonicalizing(['Semua UPT', ...$names], $this->uptLabels($response->getContent()));
        }
    }

    public function test_master_names_match_samples_and_legacy_names_remain_selectable(): void
    {
        $admin = $this->user('admin_penandaan');
        $this->actingAs($admin);
        $dataset = $this->dataset($admin);
        $name = 'Balai POM di Surakarta';
        Upt::create(['kode' => 31, 'nama' => $name]);
        Upt::create(['kode' => 83, 'nama' => 'Loka POM di Kabupaten Bone']);
        foreach ([' BALAI POM DI  SURAKARTA ', $name, 'UPT Lama'] as $upt) {
            $dataset->dataMentah()->create(['upt' => $upt, 'evaluator_id' => $admin->id]);
        }

        foreach ($this->pages($dataset) as $type => $page) {
            foreach ([$name => 2, 'UPT Lama' => 1, 'Loka POM di Kabupaten Bone' => 0] as $filter => $expected) {
                $response = $this->get($page.'?'.http_build_query(['upt' => $filter]))->assertOk();
                $this->assertSame(['Semua UPT', $name, 'Loka POM di Kabupaten Bone', 'UPT Lama'], $this->uptLabels($response->getContent()));
                $response->assertSee('value="'.$filter.'" selected', false);
                $count = match ($type) {
                    'dashboard' => $response->viewData('summary')['total'],
                    'report' => array_sum(array_column($response->viewData('rekapGroups'), 'total_baris')),
                    default => $response->viewData('rows')->total(),
                };
                $this->assertSame($expected, $count, $type.' '.$filter);
            }
        }
    }

    public function test_only_assigned_legacy_upts_are_added_for_an_evaluator(): void
    {
        $dataset = $this->dataset($this->user('admin_penandaan'));
        $evaluator = $this->user('evaluator_penandaan');
        $dataset->dataMentah()->create(['upt' => 'UPT Rahasia']);
        $dataset->dataMentah()->create(['upt' => 'UPT Penugasan', 'evaluator_id' => $evaluator->id]);
        Upt::create(['kode' => 1, 'nama' => 'Balai Besar POM di Banda Aceh']);

        $this->actingAs($evaluator)->get(route('penandaan.dataset.show', $dataset))
            ->assertOk()->assertSee('Balai Besar POM di Banda Aceh')->assertSee('UPT Penugasan')->assertDontSee('UPT Rahasia');
    }

    private function uptLabels(string $html): array
    {
        $document = new \DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NONET);
        $options = (new \DOMXPath($document))->query('//select[@name="upt"]/option');
        $labels = [];
        foreach ($options as $option) {
            $labels[] = trim($option->textContent);
        }

        return $labels;
    }

    private function pages(DatasetPenandaan $dataset): array
    {
        return [
            'dashboard' => route('penandaan.dashboard'),
            'dataset' => route('penandaan.dataset.show', $dataset),
            'standard' => route('penandaan.standarisasi.index'),
            'report' => route('penandaan.admin.report-evaluator.index'),
        ];
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => $role, 'username' => $role, 'password' => 'password123',
            'role' => $role, 'is_active' => true,
        ]);
    }

    private function dataset(User $owner): DatasetPenandaan
    {
        return DatasetPenandaan::create([
            'nama_file_asli' => 'sampel.xls', 'path_file' => 'datasets/penandaan/sampel.xls',
            'komoditi' => 'OK', 'periode_tahun' => 2026, 'periode_bulan' => 12, 'uploaded_by' => $owner->id,
        ]);
    }
}
