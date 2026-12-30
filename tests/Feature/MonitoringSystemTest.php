<?php

namespace Tests\Feature;

use App\Mail\StudentRegistrationRejectedMail;
use App\Mail\StudentVerificationCodeMail;
use App\Models\Student;
use App\Models\StudentLeave;
use App\Models\Supervisor;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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
        Mail::fake();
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
        $this->assertEquals('awaiting_verification', $pending->approval_status);
        $this->assertFalse($pending->wifi_active);

        $sentCode = null;
        Mail::assertSent(StudentVerificationCodeMail::class, function ($mail) use ($pending, &$sentCode) {
            $sentCode = $mail->code;

            return $mail->hasTo($pending->user->email);
        });
        $this->assertNotNull($sentCode);

        $this->post('/verify-email', [
            'nim' => $pending->nim,
            'code' => $sentCode,
        ])->assertRedirect("/portal?nim={$pending->nim}");

        $pending->refresh();
        $this->assertEquals('approved', $pending->approval_status);
        $this->assertTrue($pending->wifi_active);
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
            ->assertJsonStructure(['rule', 'summary' => ['total_students', 'online_now', 'hadir_penuh'], 'calendar' => ['month', 'cells']]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/dosen/students/{$student->id}/history?range=week")
            ->assertOk()
            ->assertJsonStructure(['student', 'line_chart' => ['range', 'points'], 'attendances', 'dns_summary']);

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

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/reports?preset=month')
            ->assertOk()
            ->assertJsonStructure(['preset', 'range_label', 'summary' => ['total_students', 'behind_count', 'total_hours'], 'rows']);

        $pendingStudent = Student::where('approval_status', 'pending')->firstOrFail();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/pending-students')
            ->assertOk()
            ->assertJsonFragment(['nim' => $pendingStudent->nim]);

        Mail::fake();
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/dosen/students/{$pendingStudent->id}/decide", ['decision' => 'approved'])
            ->assertOk()
            ->assertJsonFragment(['approval_status' => 'awaiting_verification']);

        $this->assertEquals('awaiting_verification', $pendingStudent->fresh()->approval_status);
        Mail::assertSent(StudentVerificationCodeMail::class);
    }

    public function test_utm_email_otp_registration_reject_with_reason_and_security_controls(): void
    {
        Mail::fake();
        Storage::fake('local');

        $supervisor = Supervisor::firstOrFail();
        $dosenUser = $supervisor->user;

        // 1. Reject non-UTM email
        $this->post('/register', [
            'name' => 'Bima Sakti',
            'nim' => '230411100088',
            'email' => 'bima@gmail.com',
            'prodi' => 'Sistem Informasi',
            'angkatan' => 2023,
            'supervisor_id' => $supervisor->id,
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertSessionHasErrors('email');

        // 2. Register with valid UTM email matching NIM
        $this->post('/register', [
            'name' => 'Bima Sakti',
            'nim' => '230411100088',
            'email' => '230411100088@student.trunojoyo.ac.id',
            'prodi' => 'Sistem Informasi',
            'angkatan' => 2023,
            'supervisor_id' => $supervisor->id,
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertRedirect('/verify-email?nim=230411100088');

        $student = Student::where('nim', '230411100088')->firstOrFail();
        $this->assertEquals('pending', $student->approval_status);
        $this->assertNotNull($student->pending_wifi_secret);

        // 3. Reject with reason sends rejection email without OTP
        $this->actingAs($dosenUser)
            ->post("/dosen/students/{$student->id}/approve", [
                'action' => 'reject',
                'reason' => 'Judul skripsi belum disepakati.',
            ])
            ->assertRedirect();

        $this->assertEquals('rejected', $student->fresh()->approval_status);
        Mail::assertSent(StudentRegistrationRejectedMail::class, fn ($m) => $m->reason === 'Judul skripsi belum disepakati.');

        // 4. Rejected student can re-register, then approve -> OTP -> activates with real password (not NIM!)
        $this->post('/logout');
        $this->post('/register', [
            'name' => 'Bima Sakti',
            'nim' => '230411100088',
            'email' => '230411100088@student.trunojoyo.ac.id',
            'prodi' => 'Sistem Informasi',
            'angkatan' => 2023,
            'supervisor_id' => $supervisor->id,
            'password' => 'RahasiaBaru99',
            'password_confirmation' => 'RahasiaBaru99',
        ])->assertRedirect('/verify-email?nim=230411100088');

        $student = Student::where('nim', '230411100088')->firstOrFail();
        $this->actingAs($dosenUser)
            ->post("/dosen/students/{$student->id}/approve", ['action' => 'approve'])
            ->assertRedirect();

        $otp = null;
        Mail::assertSent(StudentVerificationCodeMail::class, function ($m) use (&$otp) {
            $otp = $m->code;

            return $m->hasTo('230411100088@student.trunojoyo.ac.id');
        });
        $this->post('/logout');
        $this->post('/verify-email', ['nim' => '230411100088', 'code' => $otp])->assertRedirect('/portal?nim=230411100088');

        $student->refresh();
        $this->assertEquals('approved', $student->approval_status);
        $this->assertNull($student->pending_wifi_secret);
        $this->assertTrue(DB::table('radcheck')->where('username', '230411100088')->where('value', 'RahasiaBaru99')->exists());

        // 5. Captive Portal blocks attacker link_login_only exfiltration
        $this->post('/portal/login', [
            'nim' => '230411100088',
            'password' => 'RahasiaBaru99',
            'link_login_only' => 'https://evil.example/steal',
        ])->assertSessionHasErrors('nim');

        // 6. Private leave attachment requires attachment and blocks unrelated student
        $andi = User::where('email', 'andi@lab.local')->firstOrFail();
        $dewi = User::where('email', 'dewi@lab.local')->firstOrFail();

        $this->actingAs($andi)
            ->post('/mahasiswa/leaves', [
                'date' => today()->toDateString(),
                'type' => 'sakit',
                'reason' => 'Demam tinggi',
                'attachment' => UploadedFile::fake()->create('surat-dokter.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $leave = StudentLeave::latest('id')->firstOrFail();
        $this->actingAs($dewi)->get("/leaves/{$leave->id}/attachment")->assertForbidden();
        $this->actingAs($andi)->get("/leaves/{$leave->id}/attachment")->assertOk();
    }

    public function test_stage_advance_awards_badge_and_notifies_peer_students(): void
    {
        $dosenUser = User::where('email', 'dosen@lab.local')->firstOrFail();
        $dewiUser = User::where('email', 'dewi@lab.local')->firstOrFail();
        $rakaUser = User::where('email', 'raka@lab.local')->firstOrFail();
        $dewi = $dewiUser->student;

        // Mahasiswa cannot change stage directly; can only update thesis title
        $this->actingAs($dewiUser)
            ->post('/mahasiswa/progress', ['current_stage' => 'lulus'])
            ->assertForbidden();

        $this->actingAs($dewiUser)
            ->post('/mahasiswa/stage', [
                'current_stage' => 'lulus',
                'thesis_title' => 'Prediksi Risiko Keterlambatan Kelulusan Menggunakan Random Forest',
            ])
            ->assertRedirect();
        $this->assertNotEquals('lulus', $dewi->fresh()->current_stage);

        // Dosen advances Dewi to Revisi Skripsi -> creates milestone & notifies peer Raka
        $this->actingAs($dosenUser)
            ->post("/dosen/students/{$dewi->id}/progress", [
                'current_stage' => 'revisi_skripsi',
            ])
            ->assertRedirect();

        $this->assertEquals('revisi_skripsi', $dewi->fresh()->current_stage);
        $this->assertDatabaseHas('lab_milestones', [
            'title' => 'Dewi Lestari mencapai tahap Revisi Skripsi',
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $rakaUser->id,
            'type' => 'peer_milestone',
            'title' => 'Pencapaian Lab: Dewi Lestari (Revisi Skripsi)',
        ]);

        $milestone = \App\Models\LabMilestone::where('title', 'Dewi Lestari mencapai tahap Revisi Skripsi')->firstOrFail();

        $this->actingAs($rakaUser)
            ->post("/mahasiswa/milestones/{$milestone->id}/cheer")
            ->assertRedirect();

        $this->assertEquals(1, $milestone->fresh()->cheers_count);
    }

    public function test_academic_status_disables_wifi_and_reports_and_progress_work(): void
    {
        $admin = User::where('email', 'admin@lab.local')->firstOrFail();
        $dosen = User::where('email', 'dosen@lab.local')->firstOrFail();
        $student = Student::where('nim', '20220001')->firstOrFail();

        // 4-stage progress update & behind-schedule detection (proposal = 25% vs ~67% expected)
        $this->actingAs($dosen)
            ->post("/dosen/students/{$student->id}/progress", [
                'current_stage' => 'proposal',
                'lab_start_date' => today()->subMonths(4)->toDateString(),
                'target_finish_date' => today()->addMonths(2)->toDateString(),
            ])
            ->assertRedirect();

        $summary = $student->fresh()->progressSummary();
        $this->assertEquals(25.0, $summary['actual']);
        $this->assertTrue($summary['is_behind']);

        // Reports page & CSV export
        $this->actingAs($admin)->get('/reports?preset=month')->assertOk()->assertSee('Andi Pratama');
        $this->actingAs($dosen)->get('/reports/csv?preset=month')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Academic status -> lulus removes RADIUS radcheck and blocks captive portal
        $this->actingAs($admin)
            ->post("/admin/students/{$student->id}/academic-status", ['academic_status' => 'lulus'])
            ->assertRedirect();

        $student->refresh();
        $this->assertEquals('lulus', $student->academic_status);
        $this->assertFalse($student->wifi_active);
        $this->assertFalse(DB::table('radcheck')->where('username', $student->nim)->exists());

        // Lulus student remains visible in Admin reports, but removed from Dosen reports (Web & Android API)
        $this->actingAs($admin)->get('/reports?preset=month')->assertOk()->assertSee('Andi Pratama');
        $this->actingAs($dosen)->get('/reports?preset=month')->assertOk()->assertDontSee('Andi Pratama');
        $dosenToken = $dosen->createToken('test-lulus-report')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$dosenToken)
            ->getJson('/api/dosen/reports?preset=month')
            ->assertOk()
            ->assertJsonMissing(['nim' => '20220001']);

        $this->post('/portal/login', [
            'nim' => '20220001',
            'password' => 'mahasiswa123',
        ])->assertSessionHasErrors('nim');
    }

    public function test_split_pages_profile_tiered_badges_and_password_sync(): void
    {
        $mhs = User::where('email', 'andi@lab.local')->firstOrFail();
        $dosen = User::where('email', 'dosen@lab.local')->firstOrFail();

        $this->actingAs($mhs)->get('/mahasiswa/progres')->assertOk()->assertSee('Tahap &amp; Progres Skripsi', false);
        $this->actingAs($mhs)->get('/mahasiswa/kehadiran')->assertOk()->assertSee('Kalender Kehadiran');
        $this->actingAs($mhs)->get('/profile')->assertOk()->assertSee('Pejuang Pagi')->assertSee('dari 24 level didapat');
        $this->actingAs($dosen)->get('/dosen/approvals')->assertOk()->assertSee('Persetujuan Bimbingan');

        $this->actingAs($mhs)->post('/profile/password', [
            'current_password' => 'mahasiswa123',
            'password' => 'baru1234',
            'password_confirmation' => 'baru1234',
        ])->assertRedirect();

        $this->assertTrue(
            DB::table('radcheck')
                ->where('username', '20220001')
                ->where('attribute', 'Cleartext-Password')
                ->where('value', 'baru1234')
                ->exists()
        );
    }

    public function test_admin_can_manage_supervisors(): void
    {
        $admin = User::where('email', 'admin@lab.local')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/supervisors', [
                'name' => 'Dr. Hendra Wijaya, M.T.',
                'email' => 'hendra@lab.local',
                'nidn' => '',
                'department' => 'Teknik Informatika',
                'password' => 'dosen999',
            ])
            ->assertRedirect();

        $supUser = User::where('email', 'hendra@lab.local')->firstOrFail();
        $sup = $supUser->supervisor;
        $this->assertNotNull($sup);

        $this->actingAs($admin)->get('/admin/supervisors')->assertOk()->assertSee('Dr. Hendra Wijaya, M.T.');

        // Deactivate supervisor blocks login
        $this->actingAs($admin)->post("/admin/supervisors/{$sup->id}/toggle")->assertRedirect();
        $this->assertFalse($supUser->fresh()->is_active);

        $this->post('/logout');
        $this->post('/login', [
            'identifier' => 'hendra@lab.local',
            'password' => 'dosen999',
        ])->assertSessionHasErrors('identifier');

        // Edit & delete supervisor
        $this->actingAs($admin)
            ->put("/admin/supervisors/{$sup->id}", [
                'name' => 'Dr. Hendra Updated',
                'email' => 'hendra@lab.local',
                'nidn' => '',
                'department' => 'Teknik Elektro',
                'phone' => '081234',
            ])
            ->assertRedirect();
        $this->assertEquals('Teknik Elektro', $sup->fresh()->department);

        $this->actingAs($admin)->delete("/admin/supervisors/{$sup->id}")->assertRedirect();
        $this->assertNull(User::where('email', 'hendra@lab.local')->first());

        // Student filter, status ordering (aktif -> cuti -> lulus), edit & delete
        $st1 = Student::where('nim', '20220001')->firstOrFail();
        $st2 = Student::where('nim', '20220002')->firstOrFail();
        $st1->update(['academic_status' => 'lulus', 'wifi_active' => false]);
        $st2->update(['academic_status' => 'cuti', 'wifi_active' => false]);

        $this->actingAs($admin)
            ->get('/admin/students?status=lulus')
            ->assertOk()
            ->assertSee('20220001')
            ->assertDontSee('20220002');

        $this->actingAs($admin)
            ->put("/admin/students/{$st1->id}", [
                'name' => 'Andi Pratama Updated',
                'nim' => '20220001',
                'email' => $st1->user->email,
                'prodi' => 'Teknik Informatika',
                'angkatan' => 2022,
                'max_devices' => 2,
            ])
            ->assertRedirect();
        $this->assertEquals('Teknik Informatika', $st1->fresh()->prodi);

        $this->actingAs($admin)->delete("/admin/students/{$st1->id}")->assertRedirect();
        $this->assertNull(Student::where('nim', '20220001')->first());
        $this->assertFalse(DB::table('radcheck')->where('username', '20220001')->exists());
    }

    public function test_dns_noise_filter_daily_domain_scope_calendar_domains_and_report_parity(): void
    {
        $dosen = User::where('email', 'dosen@lab.local')->firstOrFail();
        $student = Student::where('nim', '20220001')->firstOrFail();

        // Noise detection filters Chrome DoH, Google beacons, AppsFlyer, WhatsApp/FB/CDN/telemetry subdomains
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('chrome.cloudflare-dns.com'));
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('beacons3.gvt2.com'));
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('2gbelh-launches.appsflyersdk.com'));
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('g.whatsapp.net'));
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('graph.facebook.com'));
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('signaler-pa.clients6.google.com'));
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('ab.chatgpt.com'));
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('yt4.ggpht.com'));
        $this->assertTrue(\App\Services\AdGuardSyncService::isNoiseDomain('accounts.google.com'));
        $this->assertFalse(\App\Services\AdGuardSyncService::isNoiseDomain('github.com'));
        $this->assertFalse(\App\Services\AdGuardSyncService::isNoiseDomain('scholar.google.com'));
        $this->assertFalse(\App\Services\AdGuardSyncService::isNoiseDomain('chatgpt.com'));
        $this->assertFalse(\App\Services\AdGuardSyncService::isNoiseDomain('colab.research.google.com'));
        $this->assertFalse(\App\Services\AdGuardSyncService::isNoiseDomain('tiktok.com'));
        $this->assertFalse(\App\Services\AdGuardSyncService::isNoiseDomain('youtube.com'));

        // Seed today (< 60m session with 80% focus) + noise domain + yesterday domain
        DB::table('radacct')->where('username', $student->nim)->delete();
        \App\Models\DailyAttendance::where('student_id', $student->id)->delete();
        \App\Models\DnsActivityLog::where('student_id', $student->id)->delete();

        \App\Models\DailyAttendance::create([
            'student_id' => $student->id,
            'date' => today()->toDateString(),
            'total_presence_minutes' => 18,
            'active_minutes' => 14,
            'productive_hits' => 8,
            'neutral_hits' => 0,
            'distraction_hits' => 2,
            'focus_score' => 80,
            'status' => 'kurang_jam',
        ]);

        \App\Models\DnsActivityLog::create([
            'student_id' => $student->id,
            'date' => today()->toDateString(),
            'framed_ip' => '192.168.50.25',
            'domain' => 'github.com',
            'category' => 'productive',
            'hit_count' => 12,
            'first_seen_at' => now()->subMinutes(10),
            'last_seen_at' => now()->subMinutes(5),
        ]);
        \App\Models\DnsActivityLog::create([
            'student_id' => $student->id,
            'date' => today()->toDateString(),
            'framed_ip' => '192.168.50.25',
            'domain' => 'youtube.com',
            'category' => 'distraction',
            'hit_count' => 2,
            'first_seen_at' => now()->subMinutes(2),
            'last_seen_at' => now()->subMinute(),
        ]);
        \App\Models\DnsActivityLog::create([
            'student_id' => $student->id,
            'date' => today()->toDateString(),
            'framed_ip' => '192.168.50.25',
            'domain' => 'beacons3.gvt2.com',
            'category' => 'neutral',
            'hit_count' => 40,
            'last_seen_at' => now(),
        ]);
        \App\Models\DnsActivityLog::create([
            'student_id' => $student->id,
            'date' => today()->subDay()->toDateString(),
            'framed_ip' => '192.168.50.25',
            'domain' => 'stackoverflow.com',
            'category' => 'productive',
            'hit_count' => 7,
            'last_seen_at' => now()->subDay(),
        ]);

        // Cleanup removes noise row and recalculates focus score cleanly (12 / (12 + 3) = 80%)
        $cleaned = app(\App\Services\AdGuardSyncService::class)->cleanupNoiseLogs();
        $this->assertEquals(1, $cleaned);
        $this->assertDatabaseMissing('dns_activity_logs', ['domain' => 'beacons3.gvt2.com']);

        // Login API and verify:
        // 1) studentHistory defaults to today only, ordered newest-first (youtube.com before github.com), with last_seen_time
        $token = $this->postJson('/api/auth/login', [
            'identifier' => 'dosen@lab.local',
            'password' => 'dosen123',
            'device_name' => 'android-test',
        ])->assertOk()->json('token');

        $history = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/dosen/students/{$student->id}/history")
            ->assertOk()
            ->assertJsonPath('dns_date_label', 'Hari Ini')
            ->json('dns_summary');

        $this->assertCount(2, $history);
        $this->assertEquals('youtube.com', $history[0]['domain']);
        $this->assertNotEmpty($history[0]['last_seen_time']);

        // 2) Calendar includes per-day domains on today's attendee (newest first)
        $calendar = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/dashboard')
            ->assertOk()
            ->json('calendar.cells');

        $todayCell = collect($calendar)->first(fn ($c) => is_array($c) && ($c['is_today'] ?? false) === true);
        $this->assertNotNull($todayCell);
        $this->assertGreaterThanOrEqual(1, $todayCell['count']);
        $andiAtt = collect($todayCell['attendees'])->firstWhere('nim', '20220001');
        $this->assertNotNull($andiAtt);
        $this->assertEquals('youtube.com', $andiAtt['domains'][0]['domain']);

        // 3) Re-syncing identical AdGuard querylog WITH sub-second microseconds must NEVER double-count hit_count
        config([
            'monitoring.adguard.url' => 'http://adguard.test',
            'monitoring.adguard.username' => 'admin',
            'monitoring.adguard.password' => 'secret',
        ]);
        DB::table('radacct')->insert([
            'username' => $student->nim,
            'framedipaddress' => '192.168.50.99',
            'acctstarttime' => now()->subMinutes(10)->toDateTimeString(),
            'acctstoptime' => null,
            'acctinputoctets' => 0,
            'acctoutputoctets' => 0,
        ]);
        $t1 = now()->subSeconds(30)->utc()->format('Y-m-d\TH:i:s').'.412891234Z';
        $t2 = now()->subSeconds(10)->utc()->format('Y-m-d\TH:i:s').'.889123456Z';
        \Illuminate\Support\Facades\Http::fake([
            'http://adguard.test/control/querylog*' => \Illuminate\Support\Facades\Http::response([
                'data' => [
                    ['client' => '192.168.50.99', 'question' => ['name' => 'www.tiktok.com'], 'time' => $t2],
                    ['client' => '192.168.50.99', 'question' => ['name' => 'tiktok.com'], 'time' => $t1],
                    ['client' => '192.168.50.99', 'question' => ['name' => 'wxdata.weather.com'], 'time' => $t2],
                    ['client' => '192.168.50.99', 'question' => ['name' => 'ohttp-relay-safebrowsing-chrome.google.fastly-edge.com'], 'time' => $t2],
                ],
            ]),
        ]);

        $adguard = app(\App\Services\AdGuardSyncService::class);
        $firstRun = $adguard->syncQueryLog();
        $secondRun = $adguard->syncQueryLog();
        $this->assertEquals(2, $firstRun['synced']);
        $this->assertEquals(0, $secondRun['synced']);
        $this->assertEquals(2, \App\Models\DnsActivityLog::where('student_id', $student->id)->where('domain', 'tiktok.com')->value('hit_count'));
        $this->assertDatabaseMissing('dns_activity_logs', ['domain' => 'wxdata.weather.com']);
        DB::table('radacct')->where('username', $student->nim)->delete();
        \App\Models\DnsActivityLog::where('student_id', $student->id)->where('domain', 'tiktok.com')->delete();
        $adguard->recalculateFocusScore($student->id, today()->toDateString());

        // 3) Reports show 1 present day, 18 minutes (0.3h), and real 80% focus (not empty/0)
        $reportRows = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/reports?preset=month')
            ->assertOk()
            ->json('rows');

        $andiRep = collect($reportRows)->firstWhere('nim', '20220001');
        $this->assertEquals(1, $andiRep['present_days']);
        $this->assertEquals(18, $andiRep['total_minutes']);
        $this->assertEquals(0.3, $andiRep['total_hours']);
        $this->assertEquals(80, $andiRep['avg_focus']);

        $filteredApiRows = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/reports?preset=custom&from='.today()->toDateString().'&to='.today()->toDateString()."&student_id={$student->id}")
            ->assertOk()
            ->json('rows');
        $this->assertCount(1, $filteredApiRows);
        $this->assertEquals('20220001', $filteredApiRows[0]['nim']);

        // Dosen Android API can update student's 4-stage thesis progress & academic status
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/dosen/students/{$student->id}/stage", ['current_stage' => 'revisi_proposal'])
            ->assertOk()
            ->assertJsonPath('stage', 'revisi_proposal')
            ->assertJsonPath('stage_label', 'Revisi Proposal')
            ->assertJsonPath('progress_actual', 50);

        // Cuti stays visible in Dosen list with Cuti status; Lulus auto-removes from active Dosen list
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/dosen/students/{$student->id}/academic-status", ['academic_status' => 'cuti'])
            ->assertOk()
            ->assertJsonPath('removed_from_active', false);

        $cutiList = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/students')
            ->assertOk()
            ->json('data');
        $this->assertEquals('cuti', collect($cutiList)->firstWhere('nim', '20220001')['academic_status']);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/dosen/students/{$student->id}/academic-status", ['academic_status' => 'lulus'])
            ->assertOk()
            ->assertJsonPath('removed_from_active', true);

        $afterLulus = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/dosen/students')
            ->assertOk()
            ->json('data');
        $this->assertNull(collect($afterLulus)->firstWhere('nim', '20220001'));

        // Restore student back to aktif for remaining assertions below
        $student->refresh()->update(['academic_status' => 'aktif', 'wifi_active' => true]);

        // 4) Hotspot context persists in session across /portal -> /register -> /portal?nim=...
        $this->get('/portal?mac=AA:BB:CC:DD:EE:FF&link-login-only=http://192.168.50.1/login&link-orig=http://10.5.6.104/mahasiswa')
            ->assertOk()
            ->assertSee('AA:BB:CC:DD:EE:FF');

        $this->get('/portal?nim=20220001')
            ->assertOk()
            ->assertSee('AA:BB:CC:DD:EE:FF')
            ->assertSee('http://192.168.50.1/login');

        // 5) Direct /portal/login from MikroTik WAN IP (10.5.6.106) hands off to MikroTik AND signs into web session (single login)
        $this->flushSession();
        $this->withServerVariables(['REMOTE_ADDR' => '10.5.6.106'])
            ->post('/portal/login', [
                'nim' => '20220001',
                'password' => 'mahasiswa123',
            ])
            ->assertOk()
            ->assertSee('http://192.168.50.1/login');
        $this->assertAuthenticatedAs($student->user, 'web');

        // 6) Admin can view student detail page directly & filter reports by student/date
        $admin = User::where('email', 'admin@lab.local')->firstOrFail();
        $this->actingAs($admin)
            ->get("/admin/students/{$student->id}")
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Aktivitas Domain');

        $this->actingAs($admin)
            ->get("/reports?preset=today&student_id={$student->id}")
            ->assertOk()
            ->assertSee('Andi Pratama');

        $csvContent = $this->actingAs($admin)
            ->get("/reports/csv?preset=today&student_id={$student->id}")
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('Andi Pratama', $csvContent);
        $this->assertStringNotContainsString('Dewi Lestari', $csvContent);
    }
}
