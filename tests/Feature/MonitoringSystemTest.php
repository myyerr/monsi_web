<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MonitoringSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_access_dashboard_and_approve_pending_student(): void
    {
        $admin = User::where('email', 'admin@lab.local')->firstOrFail();
        $pending = Student::where('approval_status', 'pending')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Ringkasan Lab Skripsi');

        $this->actingAs($admin)
            ->post("/admin/students/{$pending->id}/approve", ['action' => 'approve'])
            ->assertRedirect();

        $pending->refresh();
        $this->assertEquals('approved', $pending->approval_status);
        $this->assertTrue($pending->wifi_active);
        $this->assertTrue(DB::table('radcheck')->where('username', $pending->nim)->where('attribute', 'Cleartext-Password')->exists());
    }

    public function test_mahasiswa_can_login_via_captive_portal_and_save_logbook(): void
    {
        $this->get('/portal')->assertOk()->assertSee('Wi-Fi Lab Skripsi');

        $this->post('/portal/login', [
            'nim' => '20220001',
            'password' => 'mahasiswa123',
            'daily_goal' => 'Menyelesaikan pengujian fitur API',
        ])->assertRedirect('/mahasiswa');

        $this->get('/mahasiswa')
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Menyelesaikan pengujian fitur API');

        $this->post('/mahasiswa/logbook', [
            'daily_goal' => 'Menyelesaikan pengujian fitur API',
            'logbook_summary' => 'Semua endpoint dosen lulus uji.',
        ])->assertRedirect();

        $this->assertDatabaseHas('daily_attendances', [
            'logbook_summary' => 'Semua endpoint dosen lulus uji.',
        ]);
    }

    public function test_dosen_web_dashboard_and_android_sanctum_api(): void
    {
        $dosen = User::where('email', 'dosen@lab.local')->firstOrFail();
        $student = Student::where('nim', '20220001')->firstOrFail();

        $this->actingAs($dosen)
            ->get('/dosen')
            ->assertOk()
            ->assertSee('Pantauan Mahasiswa Bimbingan');

        $this->actingAs($dosen)
            ->get("/dosen/students/{$student->id}")
            ->assertOk()
            ->assertSee('Andi Pratama');

        $loginResp = $this->postJson('/api/auth/login', [
            'identifier' => 'dosen@lab.local',
            'password' => 'dosen123',
            'device_name' => 'android-test',
        ])->assertOk();

        $token = $loginResp->json('token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/dashboard')
            ->assertOk()
            ->assertJsonStructure(['rule', 'summary' => ['total_students', 'online_now', 'hadir_penuh']]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/live-lab')
            ->assertOk()
            ->assertJsonStructure(['data']);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/students')
            ->assertOk()
            ->assertJsonFragment(['nim' => '20220001']);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/milestones')
            ->assertOk()
            ->assertJsonStructure(['data']);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/leaves')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_stage_advance_awards_badge_and_notifies_peer_students(): void
    {
        $dewiUser = User::where('email', 'dewi@lab.local')->firstOrFail();
        $rakaUser = User::where('email', 'raka@lab.local')->firstOrFail();

        $this->actingAs($dewiUser)
            ->post('/mahasiswa/stage', [
                'current_stage' => 'bab5',
                'thesis_title' => 'Prediksi Risiko Keterlambatan Kelulusan Menggunakan Random Forest',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('lab_milestones', [
            'title' => 'Dewi Lestari mencapai tahap Selesai Bab 5',
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $rakaUser->id,
            'type' => 'peer_milestone',
            'title' => 'Pencapaian Lab: Dewi Lestari (Selesai Bab 5)',
        ]);

        $milestone = \App\Models\LabMilestone::where('title', 'Dewi Lestari mencapai tahap Selesai Bab 5')->firstOrFail();

        $this->actingAs($rakaUser)
            ->post("/mahasiswa/milestones/{$milestone->id}/cheer")
            ->assertRedirect();

        $this->assertEquals(1, $milestone->fresh()->cheers_count);
    }
}
