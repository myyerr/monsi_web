<?php

namespace App\Console\Commands;

use App\Models\DnsActivityLog;
use App\Models\Student;
use App\Services\AchievementService;
use App\Services\AdGuardSyncService;
use App\Services\RadiusSyncService;
use Illuminate\Console\Command;

class SyncMonitoringData extends Command
{
    protected $signature = 'monitoring:sync {--reset-today : Reset log DNS hari ini sebelum sinkronisasi ulang dari AdGuard}';

    protected $description = 'Sinkronisasi sesi kehadiran FreeRADIUS, log DNS AdGuard Home, badge otomatis, dan notifikasi absen';

    public function handle(
        RadiusSyncService $radiusService,
        AdGuardSyncService $adGuardService,
        AchievementService $achievementService
    ): int {
        if ($this->option('reset-today')) {
            $deleted = DnsActivityLog::whereDate('date', today()->toDateString())->delete();
            $this->info("Today DNS reset: {$deleted} rows cleared");
        }

        $updated = $radiusService->syncDailyAttendance();
        $dnsResult = $adGuardService->syncQueryLog();

        $badgesAwarded = 0;
        Student::with('user')->where('approval_status', 'approved')->each(function (Student $s) use ($achievementService, &$badgesAwarded) {
            $badgesAwarded += count($achievementService->evaluatePerformanceBadges($s));
        });

        $alerts = $radiusService->notifyAbsentStudents();

        $this->info("Attendance synced: {$updated}");
        $this->info("AdGuard DNS: {$dnsResult['status']} (entries: {$dnsResult['synced']})");
        $this->info("Badges awarded: {$badgesAwarded}");
        $this->info("Absent alerts created: {$alerts}");

        return self::SUCCESS;
    }
}
