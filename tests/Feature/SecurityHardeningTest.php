<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Dataset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $adminPenandaan;
    protected User $evaluator;
    protected User $evaluatorPenandaan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Utama',
            'username' => 'admin_sec',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->adminPenandaan = User::create([
            'name' => 'Admin Penandaan',
            'username' => 'admin_pen_sec',
            'password' => Hash::make('password123'),
            'role' => 'admin_penandaan',
            'is_active' => true,
        ]);

        $this->evaluator = User::create([
            'name' => 'Evaluator Iklan',
            'username' => 'eval_sec',
            'password' => Hash::make('password123'),
            'role' => 'evaluator',
            'is_active' => true,
        ]);

        $this->evaluatorPenandaan = User::create([
            'name' => 'Evaluator Penandaan',
            'username' => 'eval_pen_sec',
            'password' => Hash::make('password123'),
            'role' => 'evaluator_penandaan',
            'is_active' => true,
        ]);
    }

    public function test_content_security_policy_header_is_present(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
    }

    public function test_audit_log_records_login_logout_and_user_management(): void
    {
        $this->post(route('login.post'), [
            'username' => 'admin_sec',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login',
            'username' => 'admin_sec',
            'module' => 'auth',
        ]);

        // Create user
        $this->actingAs($this->admin)->post(route('pengguna.store'), [
            'name' => 'User Audit Test',
            'username' => 'user_audit_test',
            'password' => 'password123',
            'role' => 'evaluator',
            'is_active' => '1',
        ])->assertRedirect(route('pengguna.index'));

        $created = User::where('username', 'user_audit_test')->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.created',
            'target_type' => 'User',
            'target_id' => $created->id,
        ]);

        // Update user
        $this->actingAs($this->admin)->put(route('pengguna.update', $created), [
            'name' => 'User Audit Updated',
            'username' => 'user_audit_test',
            'role' => 'evaluator',
            'is_active' => '1',
        ])->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.updated',
            'target_id' => $created->id,
        ]);

        // Delete user
        $this->actingAs($this->admin)->delete(route('pengguna.destroy', $created))
            ->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deleted',
        ]);

        // Logout
        $this->actingAs($this->admin)->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.logout',
            'username' => 'admin_sec',
        ]);
    }

    public function test_audit_log_records_dataset_deletion(): void
    {
        $dataset = Dataset::create([
            'nama_file_asli' => 'audit_test.xlsx',
            'path_file' => 'datasets/audit_test.xlsx',
            'komoditi' => 'OBA',
            'periode_bulan' => 11,
            'periode_tahun' => 2026,
            'status' => 'Siap',
            'uploaded_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->delete(route('dataset.destroy', $dataset))
            ->assertRedirect(route('dataset.index'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'dataset.deleted',
            'module' => 'iklan',
            'target_type' => 'Dataset',
            'target_id' => $dataset->id,
        ]);
    }

    public function test_audit_log_page_only_accessible_by_admin(): void
    {
        AuditLog::create([
            'user_id' => $this->admin->id,
            'username' => $this->admin->username,
            'action' => 'auth.login',
            'module' => 'auth',
            'description' => 'Login test',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)->get(route('audit-log.index'))
            ->assertOk()
            ->assertSee('Log Aktivitas')
            ->assertSee('admin_sec');

        $this->actingAs($this->evaluator)->get(route('audit-log.index'))->assertStatus(403);
        $this->actingAs($this->evaluatorPenandaan)->get(route('audit-log.index'))->assertStatus(403);
        $this->actingAs($this->adminPenandaan)->get(route('audit-log.index'))->assertStatus(403);
    }
}
