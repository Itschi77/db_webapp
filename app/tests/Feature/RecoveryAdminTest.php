<?php

namespace Tests\Feature;

use App\Services\RecoveryHostService;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class RecoveryAdminTest extends TestCase
{
    private string $credentialsFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);

        $this->credentialsFile = sys_get_temp_dir().'/janus-recovery-test-'.uniqid().'.json';
        file_put_contents($this->credentialsFile, json_encode([
            'username' => 'janus-recovery',
            'password_hash' => crypt('test-secret', '$6$rounds=5000$janusrecoverytest$'),
        ]));

        config([
            'recovery.credentials_file' => $this->credentialsFile,
            'recovery.session_minutes' => 15,
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->credentialsFile);
        parent::tearDown();
    }

    public function test_recovery_login_page_is_available_without_ad_headers(): void
    {
        $this->get('/notfall-admin/login')
            ->assertOk()
            ->assertSee('JANUS Notfallzugang');
    }

    public function test_recovery_area_requires_local_login(): void
    {
        $this->get('/notfall-admin')
            ->assertRedirect(route('recovery.login'));
    }

    public function test_local_recovery_login_creates_break_glass_session(): void
    {
        $this->post('/notfall-admin/login', [
            'username' => 'janus-recovery',
            'password' => 'test-secret',
        ])
            ->assertRedirect(route('recovery.index'))
            ->assertSessionHas('recovery_username', 'janus-recovery');
    }

    public function test_bad_recovery_password_is_rejected(): void
    {
        $this->post('/notfall-admin/login', [
            'username' => 'janus-recovery',
            'password' => 'wrong',
        ])
            ->assertSessionHas('error')
            ->assertSessionMissing('recovery_authenticated_at');
    }

    public function test_keytab_sync_uses_only_recovery_helper(): void
    {
        $host = \Mockery::mock(RecoveryHostService::class);
        $host->shouldReceive('syncKeytab')->once()->andReturn([
            'message' => 'HTTP-Keytab synchronisiert und nginx geprüft.',
            'source_kvno' => 4,
            'nginx_kvno' => 4,
        ]);
        $this->app->instance(RecoveryHostService::class, $host);

        $this->withSession([
            'recovery_authenticated_at' => time(),
            'recovery_username' => 'janus-recovery',
        ])->post('/notfall-admin/keytab-sync')
            ->assertSessionHas('status', 'HTTP-Keytab synchronisiert und nginx geprüft.');
    }
}
