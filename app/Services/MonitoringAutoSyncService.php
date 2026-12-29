<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MonitoringAutoSyncService
{
    public function __construct(
        private readonly RadiusSyncService $radiusService,
        private readonly AdGuardSyncService $adGuardService,
    ) {}

    /**
     * Pull fresh RADIUS attendance and AdGuard DNS logs on demand,
     * throttled by a short cache lock so repeated refreshes stay fast.
     */
    public function syncIfStale(int $ttlSeconds = 20): bool
    {
        if (app()->runningUnitTests()) {
            return false;
        }

        if (! Cache::add('monsi_auto_sync_lock', 1, $ttlSeconds)) {
            return false;
        }

        try {
            $this->radiusService->syncDailyAttendance(today());
            $this->adGuardService->syncQueryLog();

            return true;
        } catch (\Throwable $e) {
            Log::warning('MonSI auto-sync skipped: '.$e->getMessage());

            return false;
        }
    }
}
