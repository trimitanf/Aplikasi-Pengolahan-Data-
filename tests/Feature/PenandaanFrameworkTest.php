<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenandaanFrameworkTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $adminPenandaan;
    protected User $evaluatorIklan;
    protected User $evaluatorPenandaan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Utama',
            'username' => 'admin_test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->evaluatorIklan = User::create([
            'name' => 'Evaluator Iklan OTSK',
            'username' => 'eval_iklan',
            'password' => Hash::make('password123'),
            'role' => 'evaluator',
            'is_active' => true,
        ]);

        $this->evaluatorPenandaan = User::create([
            'name' => 'Evaluator Penandaan OTSK',
            'username' => 'eval_penandaan',
            'password' => Hash::make('password123'),
            'role' => 'evaluator_penandaan',
            'is_active' => true,
        ]);

        $this->adminPenandaan = User::create([
            'name' => 'Admin Penandaan OTSK',
            'username' => 'admin_penandaan_test',
            'password' => Hash::make('password123'),
            'role' => 'admin_penandaan',
            'is_active' => true,
        ]);
    }

    public function test_admin_dapat_mengakses_modul_iklan_dan_modul_penandaan(): void
    {
        // Akses modul penandaan
        $this->actingAs($this->admin)->get(route('penandaan.dashboard'))->assertOk()->assertSee('Tren Hasil Pengawasan');
        $this->actingAs($this->admin)->get(route('penandaan.dataset.index'))->assertOk()->assertSee('Dataset Pengawasan Penandaan SIPT');
        $this->actingAs($this->admin)->get(route('penandaan.standarisasi.index'))->assertOk()->assertSee('Standarisasi Data Penandaan');
        $this->actingAs($this->admin)->get(route('penandaan.rekap.index'))->assertOk()->assertSee('Rekap Data Pengawasan Penandaan');

        // Akses modul iklan
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->admin)->get(route('dataset.index'))->assertOk();

        // Verifikasi sidebar admin merender modul iklan dan dapat mengakses penandaan
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertSee('Pengawasan Iklan');
        $response->assertSee(route('dataset.index'));

        // Verifikasi evaluator penandaan melihat seksi Pengawasan Penandaan
        $resPen = $this->actingAs($this->evaluatorPenandaan)->get(route('penandaan.dashboard'));
        $resPen->assertOk();
        $resPen->assertSee('Pengawasan Penandaan');
    }

    public function test_evaluator_iklan_dapat_mengakses_iklan_tetapi_ditolak_mengakses_penandaan(): void
    {
        // Dapat mengakses modul iklan
        $this->actingAs($this->evaluatorIklan)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->evaluatorIklan)->get(route('dataset.index'))->assertOk();

        // Ditolak 403 saat mencoba mengakses modul penandaan
        $this->actingAs($this->evaluatorIklan)->get(route('penandaan.dashboard'))->assertStatus(403);
        $this->actingAs($this->evaluatorIklan)->get(route('penandaan.dataset.index'))->assertStatus(403);
        $this->actingAs($this->evaluatorIklan)->get(route('penandaan.standarisasi.index'))->assertStatus(403);
        $this->actingAs($this->evaluatorIklan)->get(route('penandaan.rekap.index'))->assertStatus(403);

        // Sidebar evaluator iklan tidak menampilkan rute penandaan
        $response = $this->actingAs($this->evaluatorIklan)->get(route('dashboard'));
        $response->assertDontSee(route('penandaan.dashboard'));
        $response->assertDontSee('Dashboard Penandaan');
    }

    public function test_evaluator_penandaan_dapat_mengakses_penandaan_tetapi_ditolak_mengakses_iklan(): void
    {
        // Dapat mengakses modul penandaan
        $this->actingAs($this->evaluatorPenandaan)->get(route('penandaan.dashboard'))->assertOk();
        $this->actingAs($this->evaluatorPenandaan)->get(route('penandaan.dataset.index'))->assertOk();
        $this->actingAs($this->evaluatorPenandaan)->get(route('penandaan.standarisasi.index'))->assertOk();
        $this->actingAs($this->evaluatorPenandaan)->get(route('penandaan.rekap.index'))->assertOk();

        // Ditolak 403 saat mencoba mengakses modul iklan
        $this->actingAs($this->evaluatorPenandaan)->get(route('dashboard'))->assertStatus(403);
        $this->actingAs($this->evaluatorPenandaan)->get(route('dataset.index'))->assertStatus(403);
        $this->actingAs($this->evaluatorPenandaan)->get(route('standarisasi.index'))->assertStatus(403);
        $this->actingAs($this->evaluatorPenandaan)->get(route('rekap.index'))->assertStatus(403);

        // Sidebar evaluator penandaan hanya menampilkan modul penandaan
        $response = $this->actingAs($this->evaluatorPenandaan)->get(route('penandaan.dashboard'));
        $response->assertSee(route('penandaan.dataset.index'));
        $response->assertDontSee(route('dataset.index'));
    }

    public function test_redirect_root_sesuai_role(): void
    {
        // Evaluator penandaan ke penandaan.dashboard
        $this->actingAs($this->evaluatorPenandaan)->get('/')
            ->assertRedirect(route('penandaan.dashboard'));

        // Evaluator iklan ke dashboard
        $this->actingAs($this->evaluatorIklan)->get('/')
            ->assertRedirect(route('dashboard'));

        // Admin ke dashboard
        $this->actingAs($this->admin)->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_login_controller_mengarahkan_evaluator_penandaan_ke_dashboard_penandaan(): void
    {
        $response = $this->post(route('login.post'), [
            'username' => 'eval_penandaan',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('penandaan.dashboard'));
    }

    public function test_kelola_pengguna_dapat_mendaftarkan_dan_memfilter_evaluator_penandaan(): void
    {
        // Tambah user evaluator_penandaan baru
        $response = $this->actingAs($this->admin)->post(route('pengguna.store'), [
            'name' => 'Staf Baru Penandaan',
            'username' => 'staf_penandaan_1',
            'password' => 'password123',
            'role' => 'evaluator_penandaan',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('pengguna.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'staf_penandaan_1',
            'role' => 'evaluator_penandaan',
        ]);

        // Filter laman pengguna berdasarkan role evaluator_penandaan
        $pageResponse = $this->actingAs($this->admin)->get(route('pengguna.index', ['role' => 'evaluator_penandaan']));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Staf Baru Penandaan');
        $pageResponse->assertSee('Evaluator Penandaan');
    }

    public function test_admin_penandaan_dapat_mengakses_admin_penandaan_dan_ditolak_di_iklan(): void
    {
        // Dapat mengakses seluruh halaman operasional dan admin penandaan
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.dashboard'))->assertOk();
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.dataset.index'))->assertOk();
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.standarisasi.index'))->assertOk();
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.rekap.index'))->assertOk();
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.admin.report-evaluator.index'))->assertOk();
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.admin.kamus-kategori.index'))->assertOk();
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.admin.aturan-standarisasi.index'))->assertOk();
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.admin.target-iku.index'))->assertOk();
        $this->actingAs($this->adminPenandaan)->get(route('penandaan.admin.pengguna.index'))
            ->assertOk()
            ->assertSee('Admin Penandaan OTSK')
            ->assertSee('Evaluator Penandaan OTSK');

        // Ditolak 403 saat mencoba mengakses modul Iklan maupun menu Admin Iklan/Utama
        $this->actingAs($this->adminPenandaan)->get(route('dashboard'))->assertStatus(403);
        $this->actingAs($this->adminPenandaan)->get(route('dataset.index'))->assertStatus(403);
        $this->actingAs($this->adminPenandaan)->get(route('kamus-kode.index'))->assertStatus(403);
        $this->actingAs($this->adminPenandaan)->get(route('aturan-konversi.index'))->assertStatus(403);
        $this->actingAs($this->adminPenandaan)->get(route('target-iku.index'))->assertStatus(403);
        $this->actingAs($this->adminPenandaan)->get(route('report-evaluator.index'))->assertStatus(403);
        $this->actingAs($this->adminPenandaan)->get(route('pengguna.index'))->assertStatus(403);

        // Sidebar admin_penandaan menampilkan menu admin penandaan dan menyembunyikan rute iklan
        $sidebarResponse = $this->actingAs($this->adminPenandaan)->get(route('penandaan.dashboard'));
        $sidebarResponse->assertSee('Menu Admin Penandaan');
        $sidebarResponse->assertDontSee(route('penandaan.admin.kamus-kategori.index'));
        $sidebarResponse->assertDontSee(route('penandaan.admin.target-iku.index'));
        $sidebarResponse->assertDontSee(route('penandaan.admin.aturan-standarisasi.index'));
        $sidebarResponse->assertDontSee(route('penandaan.admin.pengguna.index'));
        $sidebarResponse->assertDontSee(route('dataset.index'));
        $sidebarResponse->assertDontSee(route('kamus-kode.index'));
    }

    public function test_admin_can_manage_targets_and_category_aliases(): void
    {
        $target = route('penandaan.admin.target-iku.store');
        $alias = route('penandaan.admin.kamus-kategori.store');
        $this->actingAs($this->evaluatorPenandaan)->post($target)->assertForbidden();
        $this->post($alias)->assertForbidden();
        $this->actingAs($this->adminPenandaan);
        foreach ([10, 20] as $value) {
            $this->post($target, ['tahun' => 2026, 'indikator' => 'Jumlah', 'target' => $value, 'satuan' => 'sampel'])
                ->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('penandaan_targets', 1);
        $this->assertDatabaseHas('penandaan_targets', ['target' => 20]);
        $this->post($alias, ['alias' => 'Contoh  SIPT', 'kategori' => 'Mayor'])->assertSessionHasNoErrors();
        $this->get($alias)->assertOk()->assertSee('contoh sipt');
        $id = \Illuminate\Support\Facades\DB::table('penandaan_categories')->value('id');
        $this->delete(route('penandaan.admin.kamus-kategori.destroy', $id))->assertRedirect();
        $this->assertDatabaseCount('penandaan_categories', 0);
    }

    public function test_evaluator_ditolak_mengakses_laman_admin_penandaan(): void
    {
        foreach ([
            'penandaan.admin.report-evaluator.index',
            'penandaan.admin.kamus-kategori.index',
            'penandaan.admin.aturan-standarisasi.index',
            'penandaan.admin.target-iku.index',
            'penandaan.admin.pengguna.index',
        ] as $routeName) {
            $this->actingAs($this->evaluatorPenandaan)->get(route($routeName))->assertStatus(403);
            $this->actingAs($this->evaluatorIklan)->get(route($routeName))->assertStatus(403);
        }
    }

    public function test_redirect_root_dan_login_untuk_admin_penandaan(): void
    {
        $this->actingAs($this->adminPenandaan)->get('/')
            ->assertRedirect(route('penandaan.dashboard'));

        auth()->logout();
        session()->flush();

        $response = $this->post(route('login.post'), [
            'username' => 'admin_penandaan_test',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('penandaan.dashboard'));
    }

    public function test_kelola_pengguna_dapat_mendaftarkan_dan_memfilter_admin_penandaan(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pengguna.store'), [
            'name' => 'PIC Admin Penandaan',
            'username' => 'pic_admin_penandaan',
            'password' => 'password123',
            'role' => 'admin_penandaan',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('pengguna.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'pic_admin_penandaan',
            'role' => 'admin_penandaan',
        ]);

        $pageResponse = $this->actingAs($this->admin)->get(route('pengguna.index', ['role' => 'admin_penandaan']));
        $pageResponse->assertOk();
        $pageResponse->assertSee('PIC Admin Penandaan');
        $pageResponse->assertSee('Admin Penandaan');
    }

    public function test_isolasi_view_namespace_dan_tautan_beranda_penandaan(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\View::exists('iklan::dashboard'));
        $this->assertTrue(\Illuminate\Support\Facades\View::exists('penandaan::dashboard'));
        $this->assertTrue(\Illuminate\Support\Facades\View::exists('iklan::dataset.index'));
        $this->assertTrue(\Illuminate\Support\Facades\View::exists('penandaan::dataset.index'));

        // Pastikan tautan Beranda untuk evaluator Penandaan mengarah ke penandaan.dashboard, bukan /dashboard (403)
        $response = $this->actingAs($this->evaluatorPenandaan)->get(route('penandaan.dashboard'));
        $response->assertOk();
        $response->assertSee('href="' . route('penandaan.dashboard') . '"', false);
        $response->assertDontSee('href="' . route('dashboard') . '"', false);
    }
}
