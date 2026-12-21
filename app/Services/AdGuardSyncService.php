<?php

namespace App\Services;

use App\Models\DailyAttendance;
use App\Models\DnsActivityLog;
use App\Models\DomainCategory;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class AdGuardSyncService
{
    public function syncQueryLog(): array
    {
        $baseUrl = rtrim((string) config('monitoring.adguard.url'), '/');
        $username = (string) config('monitoring.adguard.username');
        $password = (string) config('monitoring.adguard.password');

        if ($baseUrl === '' || $username === '' || $password === '') {
            return ['status' => 'skipped', 'reason' => 'AdGuard credentials not configured', 'synced' => 0];
        }

        if (! Schema::hasTable('radacct')) {
            return ['status' => 'skipped', 'reason' => 'radacct table missing', 'synced' => 0];
        }

        try {
            $response = Http::timeout(8)
                ->withBasicAuth($username, $password)
                ->get("{$baseUrl}/control/querylog", ['limit' => 500]);

            if (! $response->successful()) {
                return ['status' => 'error', 'reason' => "HTTP {$response->status()}", 'synced' => 0];
            }

            $entries = $response->json('data', []);
        } catch (\Throwable $e) {
            return ['status' => 'error', 'reason' => $e->getMessage(), 'synced' => 0];
        }

        $categories = DomainCategory::all();
        $studentsByNim = Student::all()->keyBy('nim');
        $affectedPairs = [];
        $synced = 0;

        foreach ($entries as $entry) {
            $clientIp = $entry['client'] ?? null;
            $domain = strtolower(trim((string) ($entry['question']['name'] ?? ''), '.'));
            $timeRaw = $entry['time'] ?? null;

            if (! $clientIp || $domain === '' || ! $timeRaw) {
                continue;
            }

            $timestamp = Carbon::parse($timeRaw)->utc();
            $tsStr = $timestamp->toDateTimeString();

            $session = DB::table('radacct')
                ->where('framedipaddress', $clientIp)
                ->where('acctstarttime', '<=', $tsStr)
                ->where(function ($q) use ($tsStr) {
                    $q->whereNull('acctstoptime')
                        ->orWhere('acctstoptime', '>=', $tsStr);
                })
                ->orderByDesc('acctstarttime')
                ->first();

            if (! $session || ! $studentsByNim->has($session->username)) {
                continue;
            }

            $student = $studentsByNim->get($session->username);
            $category = $this->classifyDomain($domain, $categories);
            $dateStr = $timestamp->copy()->setTimezone('Asia/Jakarta')->toDateString();

            $existing = DnsActivityLog::where('student_id', $student->id)
                ->whereDate('date', $dateStr)
                ->where('domain', $domain)
                ->first();

            if ($existing) {
                if ($existing->last_seen_at && $timestamp->lte($existing->last_seen_at)) {
                    continue;
                }
                $existing->increment('hit_count');
                $existing->update([
                    'framed_ip' => $clientIp,
                    'category' => $category,
                    'last_seen_at' => $timestamp,
                ]);
            } else {
                DnsActivityLog::create([
                    'student_id' => $student->id,
                    'date' => $dateStr,
                    'framed_ip' => $clientIp,
                    'domain' => $domain,
                    'category' => $category,
                    'hit_count' => 1,
                    'first_seen_at' => $timestamp,
                    'last_seen_at' => $timestamp,
                ]);
            }

            $affectedPairs["{$student->id}|{$dateStr}"] = [$student->id, $dateStr];
            $synced++;
        }

        foreach ($affectedPairs as [$studentId, $dateStr]) {
            $this->recalculateFocusScore($studentId, $dateStr);
        }

        return ['status' => 'ok', 'synced' => $synced, 'students_updated' => count($affectedPairs)];
    }

    public function classifyDomain(string $domain, Collection $categories): string
    {
        $domain = strtolower(trim($domain, '.'));

        foreach ($categories as $cat) {
            $pattern = strtolower(trim($cat->domain_pattern, '.'));
            if ($domain === $pattern || str_ends_with($domain, ".{$pattern}")) {
                return $cat->category;
            }
        }

        return 'neutral';
    }

    public function recalculateFocusScore(int $studentId, string $dateStr): void
    {
        $totals = DnsActivityLog::where('student_id', $studentId)
            ->whereDate('date', $dateStr)
            ->selectRaw("
                SUM(CASE WHEN category = 'productive' THEN hit_count ELSE 0 END) as productive_hits,
                SUM(CASE WHEN category = 'neutral' THEN hit_count ELSE 0 END) as neutral_hits,
                SUM(CASE WHEN category = 'distraction' THEN hit_count ELSE 0 END) as distraction_hits
            ")
            ->first();

        $prod = (int) ($totals->productive_hits ?? 0);
        $neut = (int) ($totals->neutral_hits ?? 0);
        $dist = (int) ($totals->distraction_hits ?? 0);
        $weightedTotal = ($prod * 1.0) + ($neut * 0.5) + ($dist * 1.5);

        $focusScore = $weightedTotal > 0
            ? (int) max(0, min(100, round((($prod + ($neut * 0.5)) / $weightedTotal) * 100)))
            : 100;

        DailyAttendance::where('student_id', $studentId)
            ->whereDate('date', $dateStr)
            ->update([
                'productive_hits' => $prod,
                'neutral_hits' => $neut,
                'distraction_hits' => $dist,
                'focus_score' => $focusScore,
            ]);
    }
}
