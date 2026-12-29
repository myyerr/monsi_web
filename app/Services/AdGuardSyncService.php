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
    /**
     * Background OS, browser telemetry, DoH probe, CDN, and mobile SDK domains
     * that fire automatically without the student visiting them.
     */
    private const NOISE_EXACT_HOSTS = [
        'graph.facebook.com',
        'b-graph.facebook.com',
        'edge-mqtt.facebook.com',
        'star.c10r.facebook.com',
        'accounts.google.com',
        'accounts.youtube.com',
        'history.google.com',
        'play.google.com',
        'ogs.google.com',
        'apis.google.com',
        'signaler-pa.clients6.google.com',
        'connectivitycheck.gstatic.com',
        'connectivitycheck.android.com',
        'clients3.google.com',
        'clients4.google.com',
        'clients6.google.com',
        'mtalk.google.com',
        'alt1-mtalk.google.com',
        'alt2-mtalk.google.com',
        'alt3-mtalk.google.com',
        'alt4-mtalk.google.com',
        'alt5-mtalk.google.com',
        'alt6-mtalk.google.com',
        'alt7-mtalk.google.com',
        'alt8-mtalk.google.com',
        'android.clients.google.com',
        'safebrowsing.googleapis.com',
        'update.googleapis.com',
        'optimizationguide-pa.googleapis.com',
        'play-fe.googleapis.com',
        'play.googleapis.com',
        'fcm.googleapis.com',
        'fcmregistrations.googleapis.com',
        'firebaselogging.googleapis.com',
        'firebaseinstallations.googleapis.com',
        'adservice.google.com',
        'dns.google',
        'dns.quad9.net',
        'cloudflare-dns.com',
        'mozilla.cloudflare-dns.com',
        'chrome.cloudflare-dns.com',
        'detectportal.firefox.com',
        'captive.apple.com',
        'mask.icloud.com',
        'mask-h2.icloud.com',
        'www.msftconnecttest.com',
        'www.msftncsi.com',
        'dns.msftncsi.com',
        'login.microsoftonline.com',
        'ecs.office.com',
        'substrate.office.com',
        'config.teams.microsoft.com',
        'relay.communication.microsoft.com',
        'fd.api.iris.microsoft.com',
        'prod.rewardsplatform.microsoft.com',
        'dcg.microsoft.com',
        'time.windows.com',
        'time.google.com',
        'time.apple.com',
        'pool.ntp.org',
        'wpad',
        'localhost',
    ];

    private const NOISE_SUFFIXES = [
        'cloudflare-dns.com',
        'gvt1.com',
        'gvt2.com',
        'gvt3.com',
        'ggpht.com',
        'ytimg.com',
        'googlevideo.com',
        'withgoogle.com',
        'fastly-edge.com',
        '1e100.net',
        'oaistatic.com',
        'oaiusercontent.com',
        'githubassets.com',
        'githubusercontent.com',
        'tiktokcdn.com',
        'tiktokcdn-us.com',
        'tiktokcdn-eu.com',
        'ttwstatic.com',
        'bytefcdn.com',
        'byteimg.com',
        'tiktokv.com',
        'tiktokv.us',
        'twimg.com',
        'cdninstagram.com',
        'appsflyersdk.com',
        'appsflyer.com',
        'app-measurement.com',
        'crashlytics.com',
        'doubleclick.net',
        'googlesyndication.com',
        'googleadservices.com',
        'googletagmanager.com',
        'google-analytics.com',
        'adnxs.com',
        'ads.linkedin.com',
        'gstatic.com',
        'googleusercontent.com',
        'googleapis.com',
        'whatsapp.net',
        'fbcdn.net',
        'fbsbx.com',
        'msftconnecttest.com',
        'msftncsi.com',
        'windowsupdate.com',
        'update.microsoft.com',
        'telemetry.microsoft.com',
        'data.microsoft.com',
        'microsoftpersonalcontent.com',
        'msn.com',
        'nelreports.net',
        'office.net',
        'azureedge.net',
        'signalr.net',
        'aa-rt.sharepoint.com',
        'vscode-cdn.net',
        'tailscale.com',
        'brave.com',
        's3.amazonaws.com',
        'on.aws',
        'ts.net',
        'nflximg.net',
        'nflxso.net',
        'nflxext.com',
        'vimeocdn.com',
        'onetrust.io',
        'onetrust.com',
        'adsrvr.org',
        'sc-static.net',
        'facebook.net',
        'recaptcha.net',
        'googlezip.net',
        'leadforensics.com',
        'featureassets.org',
        'prodregistryv2.org',
        'lenovo.com',
        'wns.windows.com',
        'mp.microsoft.com',
        'run.app',
        'stardesk.net',
        'weather.com',
        'apple-dns.net',
        'push.apple.com',
        'ls.apple.com',
        'cdn-apple.com',
        'icloud.com',
        'digicert.com',
        'pki.goog',
        'lencr.org',
        'sectigo.com',
        'verisign.com',
        'amazontrust.com',
        'sentry.io',
        'adjust.com',
        'branch.io',
        'onesignal.com',
        'scorecardresearch.com',
        'akamaihd.net',
        'akamaiedge.net',
        'akadns.net',
        'edgekey.net',
        'edgesuite.net',
        'fastly.net',
        'cloudfront.net',
        'xiaomi.com',
        'miui.com',
        'heytapmobi.com',
        'coloros.com',
        'vivo.com.cn',
        'samsungcloud.com',
        'samsungosp.com',
        'byteoversea.com',
        'ibytedtos.com',
        'in-addr.arpa',
        'ip6.arpa',
        'home.arpa',
        'local',
        'lan',
    ];

    public static function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain, '.'));
        if (str_starts_with($domain, 'www.')) {
            $domain = substr($domain, 4);
        } elseif (str_starts_with($domain, 'm.') && substr_count($domain, '.') >= 2) {
            $domain = substr($domain, 2);
        }

        return $domain;
    }

    public static function isNoiseDomain(string $domain, ?Collection $categories = null): bool
    {
        $domain = strtolower(trim($domain, '.'));
        if ($domain === '' || ! str_contains($domain, '.')) {
            return true;
        }

        if (filter_var($domain, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        // Respect explicit exact domain rules configured by admin
        if ($categories !== null) {
            foreach ($categories as $cat) {
                if (strtolower(trim($cat->domain_pattern, '.')) === $domain) {
                    return false;
                }
            }
        }

        if (in_array($domain, self::NOISE_EXACT_HOSTS, true)) {
            return true;
        }

        // Google internal client/telemetry endpoints at any subdomain depth
        if (preg_match('/(^|\.)clients\d*\.google\.com$/', $domain)) {
            return true;
        }

        // Common automated background host prefixes (telemetry, A/B testing, API/auth/updater, CDN, sockets)
        if (preg_match('/^(ab|api\d*|t|px|csp|wxdata|ocsp\d*|crl\d*|telemetry|metrics|analytics|stats|events|beacons?\d*|signaler-pa|connectivitycheck|captive|push|mqtt|edge-mqtt|safebrowsing|clients\d*|mtalk|alt\d+-mtalk|static\d*|cdn\d*|assets\d*|img\d*|images\d*|fonts\d*|media\d*|edge\d*|collector|alive|ws\d*|realtime|logging|logs?|crash|diag|diagnostics|detectportal|pki|scontent[^.]*|ohttp-[^.]*|go-updater|variations|pkgs|accounts|login|auth|sso|ads|ad|config|relay|ecs|substrate|browser\.events|fd\.api|prod\.rewardsplatform|dcg|errors|ichnaea-web|cookies-data|geolocation|filedownload|player|lensflare|arclight|vod-adaptive[^.]*|secure)\./', $domain)) {
            return true;
        }

        foreach (self::NOISE_SUFFIXES as $suffix) {
            if ($domain === $suffix || str_ends_with($domain, ".{$suffix}")) {
                return true;
            }
        }

        return false;
    }

    public function syncQueryLog(): array
    {
        $categories = DomainCategory::all();
        $cleaned = $this->cleanupNoiseLogs($categories);

        $baseUrl = rtrim((string) config('monitoring.adguard.url'), '/');
        $username = (string) config('monitoring.adguard.username');
        $password = (string) config('monitoring.adguard.password');

        if ($baseUrl === '' || $username === '' || $password === '') {
            return ['status' => 'skipped', 'reason' => 'AdGuard credentials not configured', 'synced' => 0, 'cleaned' => $cleaned];
        }

        if (! Schema::hasTable('radacct')) {
            return ['status' => 'skipped', 'reason' => 'radacct table missing', 'synced' => 0, 'cleaned' => $cleaned];
        }

        try {
            $response = Http::timeout(8)
                ->withBasicAuth($username, $password)
                ->get("{$baseUrl}/control/querylog", ['limit' => 1000]);

            if (! $response->successful()) {
                return ['status' => 'error', 'reason' => "HTTP {$response->status()}", 'synced' => 0, 'cleaned' => $cleaned];
            }

            $entries = $response->json('data', []);
        } catch (\Throwable $e) {
            return ['status' => 'error', 'reason' => $e->getMessage(), 'synced' => 0, 'cleaned' => $cleaned];
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $isPgsql = DB::getDriverName() === 'pgsql';
        $studentsByNim = Student::all()->keyBy('nim');
        $affectedPairs = [];
        $synced = 0;

        // AdGuard returns newest-first; iterate oldest-first so last_seen_at advances monotonically without double-counting.
        foreach (array_reverse($entries) as $entry) {
            $clientIp = $entry['client'] ?? null;
            $rawDomain = strtolower(trim((string) ($entry['question']['name'] ?? ''), '.'));
            $timeRaw = $entry['time'] ?? null;

            if (! $clientIp || $rawDomain === '' || ! $timeRaw) {
                continue;
            }

            if (self::isNoiseDomain($rawDomain, $categories)) {
                continue;
            }

            $domain = self::normalizeDomain($rawDomain);
            if (self::isNoiseDomain($domain, $categories)) {
                continue;
            }

            $utcTs = Carbon::parse($timeRaw)->utc();
            // Truncate sub-second microseconds to match PostgreSQL timestamp(0) so repeated syncs never double-count.
            $localTs = $utcTs->copy()->setTimezone($tz)->startOfSecond();
            $radacctTsStr = $isPgsql ? $utcTs->copy()->startOfSecond()->toDateTimeString() : $localTs->toDateTimeString();

            $session = DB::table('radacct')
                ->where('framedipaddress', $clientIp)
                ->where('acctstarttime', '<=', $radacctTsStr)
                ->where(function ($q) use ($radacctTsStr) {
                    $q->whereNull('acctstoptime')
                        ->orWhere('acctstoptime', '>=', $radacctTsStr);
                })
                ->orderByDesc('acctstarttime')
                ->first();

            if (! $session || ! $studentsByNim->has($session->username)) {
                continue;
            }

            $student = $studentsByNim->get($session->username);
            $category = $this->classifyDomain($domain, $categories);
            $dateStr = $localTs->toDateString();

            $existing = DnsActivityLog::where('student_id', $student->id)
                ->whereDate('date', $dateStr)
                ->where('domain', $domain)
                ->first();

            if ($existing) {
                if ($existing->last_seen_at && $localTs->lte($existing->last_seen_at)) {
                    continue;
                }
                $existing->increment('hit_count');
                $existing->update([
                    'framed_ip' => $clientIp,
                    'category' => $category,
                    'last_seen_at' => $localTs,
                ]);
            } else {
                DnsActivityLog::create([
                    'student_id' => $student->id,
                    'date' => $dateStr,
                    'framed_ip' => $clientIp,
                    'domain' => $domain,
                    'category' => $category,
                    'hit_count' => 1,
                    'first_seen_at' => $localTs,
                    'last_seen_at' => $localTs,
                ]);
            }

            $affectedPairs["{$student->id}|{$dateStr}"] = [$student->id, $dateStr];
            $synced++;
        }

        foreach ($affectedPairs as [$studentId, $dateStr]) {
            $this->recalculateFocusScore($studentId, $dateStr);
        }

        return [
            'status' => 'ok',
            'synced' => $synced,
            'cleaned' => $cleaned,
            'students_updated' => count($affectedPairs),
        ];
    }

    public function cleanupNoiseLogs(?Collection $categories = null): int
    {
        if (! Schema::hasTable('dns_activity_logs')) {
            return 0;
        }

        $categories ??= DomainCategory::all();
        $rows = DnsActivityLog::all(['id', 'student_id', 'date', 'domain']);
        $deleteIds = [];
        $affectedPairs = [];

        foreach ($rows as $row) {
            if (self::isNoiseDomain((string) $row->domain, $categories)) {
                $deleteIds[] = $row->id;
                $dateStr = $row->date instanceof Carbon ? $row->date->toDateString() : Carbon::parse($row->date)->toDateString();
                $affectedPairs["{$row->student_id}|{$dateStr}"] = [$row->student_id, $dateStr];
            }
        }

        if (empty($deleteIds)) {
            return 0;
        }

        DnsActivityLog::whereIn('id', $deleteIds)->delete();

        foreach ($affectedPairs as [$studentId, $dateStr]) {
            $this->recalculateFocusScore($studentId, $dateStr);
        }

        return count($deleteIds);
    }

    private const PRIMARY_EXTRA_HOSTS = [
        'whatsapp.com',
        'web.whatsapp.com',
        'google.com',
        'google.co.id',
        'drive.google.com',
        'colab.research.google.com',
        'gemini.google.com',
        'facebook.com',
        'canva.com',
        'notion.so',
        'kaggle.com',
        'medium.com',
        'wikipedia.org',
        'linkedin.com',
        'vimeo.com',
        'bing.com',
    ];

    public static function isPrimaryDisplayDomain(string $domain, Collection $categories): bool
    {
        $domain = self::normalizeDomain($domain);

        foreach ($categories as $cat) {
            $pattern = strtolower(trim($cat->domain_pattern, '.'));
            if ($domain === $pattern || str_ends_with($domain, ".{$pattern}")) {
                return true;
            }
        }

        foreach (self::PRIMARY_EXTRA_HOSTS as $host) {
            if ($domain === $host || str_ends_with($domain, ".{$host}")) {
                return true;
            }
        }

        return false;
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

        DailyAttendance::upsertForDate($studentId, $dateStr, [
            'productive_hits' => $prod,
            'neutral_hits' => $neut,
            'distraction_hits' => $dist,
            'focus_score' => $focusScore,
        ]);
    }
}
