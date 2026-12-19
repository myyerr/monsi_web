<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Badge;
use App\Models\DailyAttendance;
use App\Models\DnsActivityLog;
use App\Models\DomainCategory;
use App\Models\LabMilestone;
use App\Models\LabRule;
use App\Models\Student;
use App\Models\StudentLeave;
use App\Models\Supervisor;
use App\Models\SupervisorNote;
use App\Models\User;
use App\Services\AchievementService;
use App\Services\RadiusSyncService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $radiusService = app(RadiusSyncService::class);
        $achievementService = app(AchievementService::class);
        $achievementService->seedDefaultBadges();

        LabRule::firstOrCreate(
            ['is_active' => true],
            [
                'name' => 'Aturan Standar Lab Skripsi (Senin-Jumat)',
                'active_days' => [1, 2, 3, 4, 5],
                'min_presence_minutes' => 360,
                'min_active_minutes' => 180,
                'min_weekly_minutes' => 1800,
                'idle_timeout_minutes' => 60,
                'max_devices_per_student' => 2,
                'absent_alert_days' => 3,
                'block_distractions' => false,
                'is_active' => true,
            ]
        );

        $domains = [
            ['github.com', 'GitHub', 'productive', false],
            ['gitlab.com', 'GitLab', 'productive', false],
            ['scholar.google.com', 'Google Scholar', 'productive', false],
            ['overleaf.com', 'Overleaf', 'productive', false],
            ['docs.google.com', 'Google Docs', 'productive', false],
            ['stackoverflow.com', 'Stack Overflow', 'productive', false],
            ['laravel.com', 'Laravel Docs', 'productive', false],
            ['ieee.org', 'IEEE Xplore', 'productive', false],
            ['sciencedirect.com', 'ScienceDirect', 'productive', false],
            ['figma.com', 'Figma', 'productive', false],
            ['chatgpt.com', 'ChatGPT', 'neutral', false],
            ['claude.ai', 'Claude', 'neutral', false],
            ['youtube.com', 'YouTube', 'neutral', false],
            ['tiktok.com', 'TikTok', 'distraction', true],
            ['instagram.com', 'Instagram', 'distraction', true],
            ['x.com', 'X / Twitter', 'distraction', true],
            ['netflix.com', 'Netflix', 'distraction', true],
            ['store.steampowered.com', 'Steam', 'distraction', true],
        ];

        foreach ($domains as [$pattern, $label, $category, $block]) {
            DomainCategory::updateOrCreate(
                ['domain_pattern' => $pattern],
                ['label' => $label, 'category' => $category, 'block_during_lab' => $block]
            );
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@lab.local'],
            [
                'name' => 'Admin Lab Skripsi',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $dosenUser1 = User::updateOrCreate(
            ['email' => 'dosen@lab.local'],
            [
                'name' => 'Dr. Budi Santoso, M.Kom.',
                'password' => Hash::make('dosen123'),
                'role' => 'dosen',
                'is_active' => true,
            ]
        );

        $dosen1 = Supervisor::updateOrCreate(
            ['user_id' => $dosenUser1->id],
            ['nidn' => '0012048501', 'department' => 'Sistem Informasi', 'phone' => '081234567890']
        );

        $dosenUser2 = User::updateOrCreate(
            ['email' => 'siti@lab.local'],
            [
                'name' => 'Siti Rahmawati, M.T.',
                'password' => Hash::make('dosen123'),
                'role' => 'dosen',
                'is_active' => true,
            ]
        );

        $dosen2 = Supervisor::updateOrCreate(
            ['user_id' => $dosenUser2->id],
            ['nidn' => '0025098802', 'department' => 'Sistem Informasi', 'phone' => '081298765432']
        );

        $studentsSeed = [
            [
                'email' => 'andi@lab.local',
                'name' => 'Andi Pratama',
                'nim' => '20220001',
                'angkatan' => 2022,
                'title' => 'Sistem Monitoring Kehadiran Skripsi Berbasis FreeRADIUS dan DNS Analytics',
                'stage' => 'bab4',
                'status' => 'approved',
                'online' => true,
                'ip' => '10.5.6.21',
                'mac' => 'AA:BB:CC:11:22:01',
            ],
            [
                'email' => 'dewi@lab.local',
                'name' => 'Dewi Lestari',
                'nim' => '20220002',
                'angkatan' => 2022,
                'title' => 'Prediksi Risiko Keterlambatan Kelulusan Menggunakan Random Forest',
                'stage' => 'bab3',
                'status' => 'approved',
                'online' => true,
                'ip' => '10.5.6.22',
                'mac' => 'AA:BB:CC:11:22:02',
            ],
            [
                'email' => 'raka@lab.local',
                'name' => 'Raka Wijaya',
                'nim' => '20220003',
                'angkatan' => 2022,
                'title' => 'Audit Keamanan Jaringan Kampus Menggunakan Metode Penetration Testing',
                'stage' => 'bab2',
                'status' => 'approved',
                'online' => false,
                'ip' => '10.5.6.23',
                'mac' => 'AA:BB:CC:11:22:03',
            ],
            [
                'email' => 'nadia@lab.local',
                'name' => 'Nadia Putri',
                'nim' => '20220004',
                'angkatan' => 2022,
                'title' => 'Optimasi Antrean Layanan Akademik Berbasis Progressive Web App',
                'stage' => 'proposal',
                'status' => 'pending',
                'online' => false,
                'ip' => null,
                'mac' => null,
            ],
        ];

        $createdStudents = [];
        foreach ($studentsSeed as $idx => $s) {
            $u = User::updateOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['name'],
                    'password' => Hash::make('mahasiswa123'),
                    'role' => 'mahasiswa',
                    'is_active' => true,
                ]
            );

            $student = Student::updateOrCreate(
                ['nim' => $s['nim']],
                [
                    'user_id' => $u->id,
                    'prodi' => 'Sistem Informasi',
                    'angkatan' => $s['angkatan'],
                    'thesis_title' => $s['title'],
                    'current_stage' => $s['stage'],
                    'approval_status' => $s['status'],
                    'wifi_active' => $s['status'] === 'approved',
                    'max_devices' => 2,
                    'registered_macs' => $s['mac'] ? [$s['mac']] : [],
                    'approved_by' => $s['status'] === 'approved' ? $admin->id : null,
                    'approved_at' => $s['status'] === 'approved' ? now()->subDays(10) : null,
                ]
            );

            $student->supervisors()->syncWithoutDetaching([
                $dosen1->id => ['role' => 'pembimbing_1'],
                $dosen2->id => ['role' => 'pembimbing_2'],
            ]);

            $radiusService->syncStudent($student, 'mahasiswa123');
            $createdStudents[$s['nim']] = [$student, $s];
        }

        // Seed demo attendance, live sessions, and DNS logs for local/dev preview
        if (! app()->isProduction()) {
            $andi = $createdStudents['20220001'][0];
            $dewi = $createdStudents['20220002'][0];
            $raka = $createdStudents['20220003'][0];

            // Active live Wi-Fi sessions in radacct
            if (Schema::hasTable('radacct')) {
                foreach ([$createdStudents['20220001'], $createdStudents['20220002']] as $idx => [$st, $meta]) {
                    $uniqueId = 'demo-live-'.$st->nim;
                    if (! DB::table('radacct')->where('acctuniqueid', $uniqueId)->exists()) {
                        DB::table('radacct')->insert([
                            'acctsessionid' => 'sess-'.$st->nim,
                            'acctuniqueid' => $uniqueId,
                            'username' => $st->nim,
                            'nasipaddress' => '10.5.6.1',
                            'acctstarttime' => now()->subMinutes(195 - ($idx * 45)),
                            'acctupdatetime' => now()->subMinutes(2),
                            'acctstoptime' => null,
                            'acctsessiontime' => (195 - ($idx * 45)) * 60,
                            'acctinputoctets' => 48 * 1048576,
                            'acctoutputoctets' => 190 * 1048576,
                            'callingstationid' => $meta['mac'],
                            'framedipaddress' => $meta['ip'],
                        ]);
                    }
                }
            }

            $historyMap = [
                $andi->id => [
                    [0, 265, 210, 92, 'kurang_jam', 'Integrasi REST API Android & uji coba querylog AdGuard', 'Endpoint login dan dashboard dosen selesai, lanjut testing di HP', 'https://github.com/andi/monsi/commit/a1b2c3'],
                    [1, 395, 310, 95, 'hadir_penuh', 'Menyelesaikan sinkronisasi FreeRADIUS PostgreSQL', 'Tabel radcheck & radacct sudah terhubung otomatis ke Laravel', 'https://github.com/andi/monsi/commit/d4e5f6'],
                    [2, 375, 285, 88, 'hadir_penuh', 'Membuat halaman login Captive Portal', 'Desain portal responsif HP & laptop selesai diuji', null],
                    [3, 410, 320, 91, 'hadir_penuh', 'Revisi Bab 3 metodologi bersama pembimbing', 'Perbaikan diagram arsitektur dan ERD selesai', null],
                ],
                $dewi->id => [
                    [0, 180, 140, 86, 'kurang_jam', 'Cleaning dataset nilai mahasiswa di Python', 'Handling missing value dan normalisasi fitur selesai 70%', null],
                    [1, 365, 260, 84, 'hadir_penuh', 'Training awal model Random Forest', 'Akurasi baseline 82.4%, lanjut hyperparameter tuning', 'https://github.com/dewi/rf-skripsi'],
                    [2, 240, 175, 76, 'kurang_jam', 'Eksplorasi fitur kehadiran mata kuliah', 'Belum sempat selesaikan visualisasi confusion matrix', null],
                    [3, 380, 290, 90, 'hadir_penuh', 'Menulis sub-bab preprocessing data', 'Draft Bab 3 bertambah 4 halaman di Overleaf', null],
                ],
                $raka->id => [
                    [0, 0, 0, 100, 'tidak_hadir', null, null, null],
                    [1, 0, 0, 100, 'tidak_hadir', null, null, null],
                    [2, 110, 65, 58, 'kurang_jam', 'Membaca referensi OWASP', null, null],
                    [3, 0, 0, 100, 'tidak_hadir', null, null, null],
                ],
            ];

            foreach ($historyMap as $studentId => $rows) {
                foreach ($rows as [$daysAgo, $presence, $active, $focus, $status, $goal, $summary, $link]) {
                    $date = today()->subDays($daysAgo);
                    $att = DailyAttendance::upsertForDate(
                        $studentId,
                        $date,
                        [
                            'first_login_at' => $presence > 0 ? $date->copy()->setTime(9, 15) : null,
                            'last_activity_at' => $presence > 0 ? $date->copy()->setTime(9, 15)->addMinutes($presence) : null,
                            'total_presence_minutes' => $presence,
                            'active_minutes' => $active,
                            'productive_hits' => $presence > 0 ? (int) round($focus * 1.4) : 0,
                            'neutral_hits' => $presence > 0 ? 32 : 0,
                            'distraction_hits' => $presence > 0 ? max(0, (int) round((100 - $focus) * 0.8)) : 0,
                            'focus_score' => $focus,
                            'status' => $status,
                            'daily_goal' => $goal,
                            'logbook_summary' => $summary,
                            'evidence_link' => $link,
                            'logbook_submitted_at' => $summary ? $date->copy()->setTime(15, 30) : null,
                        ]
                    );

                    if ($studentId === $andi->id && $daysAgo === 1) {
                        SupervisorNote::firstOrCreate(
                            ['daily_attendance_id' => $att->id, 'supervisor_id' => $dosen1->id],
                            ['note' => 'Progres sangat baik. Lanjutkan uji beban dengan 5 perangkat saat MikroTik tiba.']
                        );
                    }
                }
            }

            // Sample DNS activity logs for today
            $dnsSamples = [
                [$andi->id, '10.5.6.21', 'github.com', 'productive', 64],
                [$andi->id, '10.5.6.21', 'laravel.com', 'productive', 41],
                [$andi->id, '10.5.6.21', 'scholar.google.com', 'productive', 28],
                [$andi->id, '10.5.6.21', 'chatgpt.com', 'neutral', 19],
                [$andi->id, '10.5.6.21', 'youtube.com', 'neutral', 11],
                [$andi->id, '10.5.6.21', 'instagram.com', 'distraction', 4],
                [$dewi->id, '10.5.6.22', 'overleaf.com', 'productive', 52],
                [$dewi->id, '10.5.6.22', 'scholar.google.com', 'productive', 33],
                [$dewi->id, '10.5.6.22', 'youtube.com', 'neutral', 18],
                [$dewi->id, '10.5.6.22', 'tiktok.com', 'distraction', 9],
            ];

            foreach ($dnsSamples as [$sid, $ip, $domain, $cat, $hits]) {
                DnsActivityLog::updateOrCreate(
                    ['student_id' => $sid, 'date' => today()->toDateString(), 'domain' => $domain],
                    [
                        'framed_ip' => $ip,
                        'category' => $cat,
                        'hit_count' => $hits,
                        'first_seen_at' => now()->subHours(3),
                        'last_seen_at' => now()->subMinutes(4),
                    ]
                );
            }

            StudentLeave::firstOrCreate(
                ['student_id' => $dewi->id, 'date' => today()->addDay()->toDateString()],
                [
                    'type' => 'bimbingan_luar',
                    'reason' => 'Pengambilan data wawancara di bagian akademik fakultas.',
                    'status' => 'pending',
                ]
            );

            // Seed initial badges & peer motivation feed
            $stageBadgeMap = [
                $andi->id => ['stage_sempro', 'stage_bab1', 'stage_bab2', 'stage_bab3', 'stage_bab4', 'deep_focus'],
                $dewi->id => ['stage_sempro', 'stage_bab1', 'stage_bab2', 'stage_bab3'],
                $raka->id => ['stage_sempro', 'stage_bab1', 'stage_bab2'],
            ];

            foreach ($stageBadgeMap as $sid => $codes) {
                $st = Student::find($sid);
                $badgeIds = Badge::whereIn('code', $codes)->pluck('id');
                foreach ($badgeIds as $bid) {
                    $st->badges()->syncWithoutDetaching([$bid => ['awarded_at' => now()->subDays(2)]]);
                }
            }

            if (LabMilestone::count() === 0) {
                $bBab4 = Badge::where('code', 'stage_bab4')->first();
                $bBab3 = Badge::where('code', 'stage_bab3')->first();
                $bFocus = Badge::where('code', 'deep_focus')->first();

                LabMilestone::create([
                    'student_id' => $andi->id,
                    'badge_id' => $bBab4?->id,
                    'type' => 'stage',
                    'title' => 'Andi Pratama mencapai tahap Selesai Bab 4',
                    'message' => 'Andi Pratama (20220001) baru saja menuntaskan Selesai Bab 4 dan meraih badge Penakluk Bab 4. Yuk kejar progres skripsimu!',
                    'cheers_count' => 3,
                ]);

                LabMilestone::create([
                    'student_id' => $dewi->id,
                    'badge_id' => $bBab3?->id,
                    'type' => 'stage',
                    'title' => 'Dewi Lestari mencapai tahap Selesai Bab 3',
                    'message' => 'Dewi Lestari (20220002) baru saja menuntaskan Selesai Bab 3 dan meraih badge Arsitek Bab 3.',
                    'cheers_count' => 2,
                ]);

                LabMilestone::create([
                    'student_id' => $andi->id,
                    'badge_id' => $bFocus?->id,
                    'type' => 'badge',
                    'title' => 'Andi Pratama meraih badge Fokus 90%+',
                    'message' => 'Andi Pratama menjaga skor fokus di atas 90% pada sesi lab penuh.',
                    'cheers_count' => 1,
                ]);

                foreach ([$dewi->user_id, $raka->user_id] as $uid) {
                    AppNotification::firstOrCreate(
                        ['user_id' => $uid, 'type' => 'peer_milestone', 'title' => 'Pencapaian Lab: Andi Pratama (Selesai Bab 4)'],
                        [
                            'body' => 'Andi Pratama baru saja menuntaskan Selesai Bab 4 dan meraih badge Penakluk Bab 4. Jangan mau ketinggalan, lanjutkan progresmu!',
                            'payload' => ['student_id' => $andi->id, 'stage' => 'bab4'],
                        ]
                    );
                }
            }
        }
    }
}
