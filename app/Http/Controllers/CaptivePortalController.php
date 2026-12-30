<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\Student;
use App\Services\RadiusSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class CaptivePortalController extends Controller
{
    public function show(Request $request): View
    {
        $rawLoginOnly = (string) $request->query('link-login-only', '');
        $rawOrig = (string) $request->query('link-orig', '');
        $rawMac = (string) $request->query('mac', '');
        $rawIp = (string) $request->query('ip', '');

        $validLoginOnly = $this->isAllowedMikrotikLoginUrl($rawLoginOnly) ? $rawLoginOnly : '';

        if ($validLoginOnly !== '') {
            // Preserve MikroTik Hotspot context across /register -> /verify-email -> /portal redirect
            $request->session()->put('hotspot_ctx', [
                'link_login_only' => $validLoginOnly,
                'link_orig' => $this->sanitizeOrigUrl($rawOrig),
                'mac' => $rawMac,
                'ip' => $rawIp ?: $request->ip(),
            ]);
        }

        $ctx = (array) $request->session()->get('hotspot_ctx', []);
        $linkLoginOnly = $validLoginOnly ?: (string) ($ctx['link_login_only'] ?? '');
        $linkOrig = $rawOrig !== '' ? $this->sanitizeOrigUrl($rawOrig) : (string) ($ctx['link_orig'] ?? route('mahasiswa.dashboard'));
        $mac = $rawMac !== '' ? $rawMac : (string) ($ctx['mac'] ?? '');
        $ip = $rawIp !== '' ? $rawIp : (string) ($ctx['ip'] ?? $request->ip());

        // Even if student opened /portal directly in browser (without Wi-Fi popup), auto-target MikroTik when on lab Wi-Fi
        if ($linkLoginOnly === '' && $this->isFromMikrotikWifi($request)) {
            $defaultUrl = (string) config('monitoring.mikrotik.hotspot_login_url', 'http://192.168.50.1/login');
            if ($this->isAllowedMikrotikLoginUrl($defaultUrl)) {
                $linkLoginOnly = $defaultUrl;
            }
        }

        return view('portal.login', [
            'mac' => $mac,
            'ip' => $ip,
            'prefillNim' => trim((string) $request->query('nim', '')),
            'linkLoginOnly' => $linkLoginOnly,
            'linkOrig' => $linkOrig,
            'mikrotikError' => (string) $request->query('error', ''),
        ]);
    }

    public function authenticate(Request $request, RadiusSyncService $radiusService): View|RedirectResponse
    {
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
            'daily_goal' => ['nullable', 'string', 'max:255'],
            'link_login_only' => ['nullable', 'string', 'max:255'],
            'link_orig' => ['nullable', 'string', 'max:500'],
            'mac' => ['nullable', 'string', 'max:32'],
        ]);

        $nim = trim($data['nim']);
        $throttleKey = 'portal-login:'.strtolower($nim).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($throttleKey) / 60));

            return back()->withInput($request->only('nim', 'daily_goal'))
                ->withErrors(['nim' => "Terlalu banyak percobaan gagal. Coba lagi dalam {$minutes} menit."]);
        }

        $student = Student::with('user')->where('nim', $nim)->first();

        if (! $student || ! $student->user || ! Hash::check($data['password'], $student->user->password)) {
            RateLimiter::hit($throttleKey, 900);

            return back()->withInput($request->only('nim', 'daily_goal'))
                ->withErrors(['nim' => 'NIM atau password Wi-Fi salah.']);
        }

        if (! $student->user->is_active) {
            return back()->withInput($request->only('nim'))
                ->withErrors(['nim' => 'Akun dinonaktifkan oleh admin lab.']);
        }

        if (($student->academic_status ?? 'aktif') !== 'aktif') {
            return back()->withInput($request->only('nim'))
                ->withErrors(['nim' => "Status mahasiswa: {$student->academicStatusLabel()}. Login Wi-Fi ditolak, hubungi admin lab."]);
        }

        if ($student->approval_status === 'awaiting_verification') {
            return back()->withInput($request->only('nim'))
                ->withErrors(['nim' => 'Akun disetujui tetapi belum diaktivasi. Masukkan kode verifikasi 6 digit dari email kampus terlebih dahulu.']);
        }

        if ($student->approval_status === 'rejected') {
            return back()->withInput($request->only('nim'))
                ->withErrors(['nim' => 'Pendaftaran akun ditolak. Cek email kampus untuk melihat alasannya.']);
        }

        if ($student->approval_status !== 'approved' || ! $student->wifi_active) {
            return back()->withInput($request->only('nim'))
                ->withErrors(['nim' => 'Akun Wi-Fi belum aktif atau masih menunggu persetujuan admin/dosen.']);
        }

        RateLimiter::clear($throttleKey);

        // Ensure FreeRADIUS password matches current login password
        $radiusService->syncStudent($student, $data['password']);

        // Save daily goal if provided
        if (! empty(trim((string) ($data['daily_goal'] ?? '')))) {
            DailyAttendance::upsertForDate(
                $student->id,
                today(),
                ['daily_goal' => trim($data['daily_goal'])]
            );
        }

        // Strict allowlist check: only forward credentials to configured MikroTik Hotspot login URL
        $requestedLoginUrl = trim((string) ($data['link_login_only'] ?? ''));
        if ($requestedLoginUrl === '') {
            $requestedLoginUrl = trim((string) $request->session()->get('hotspot_ctx.link_login_only', ''));
        }
        if ($requestedLoginUrl === '' && $this->isFromMikrotikWifi($request)) {
            $requestedLoginUrl = (string) config('monitoring.mikrotik.hotspot_login_url', 'http://192.168.50.1/login');
        }

        if ($requestedLoginUrl !== '') {
            if (! $this->isAllowedMikrotikLoginUrl($requestedLoginUrl)) {
                return back()->withInput($request->only('nim', 'daily_goal'))
                    ->withErrors(['nim' => 'Alamat tujuan Hotspot MikroTik tidak valid atau tidak diizinkan.']);
            }

            $origUrl = (string) ($data['link_orig'] ?? $request->session()->get('hotspot_ctx.link_orig', ''));
            $request->session()->forget('hotspot_ctx');

            // Also sign the student into the Laravel web session so MikroTik redirect opens /mahasiswa directly (single login)
            Auth::guard('web')->login($student->user, true);
            $request->session()->regenerate();

            return view('portal.mikrotik_handoff', [
                'linkLoginOnly' => $requestedLoginUrl,
                'linkOrig' => $this->sanitizeOrigUrl($origUrl),
                'username' => $student->nim,
                'password' => $data['password'],
            ]);
        }

        // Local preview mode (before physical MikroTik redirects here)
        Auth::guard('web')->login($student->user);
        $request->session()->regenerate();

        return redirect()->route('mahasiswa.dashboard')
            ->with('status', 'Login Captive Portal berhasil (mode simulasi lokal). Target harian tersimpan.');
    }

    private function isFromMikrotikWifi(Request $request): bool
    {
        $clientIp = (string) $request->ip();
        $wanIp = (string) config('monitoring.mikrotik.wan_ip', '10.5.6.106');

        return ($wanIp !== '' && $clientIp === $wanIp)
            || str_starts_with($clientIp, '192.168.50.');
    }

    private function isAllowedMikrotikLoginUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $expected = (string) config('monitoring.mikrotik.hotspot_login_url', 'http://192.168.50.1/login');
        $parsedActual = parse_url($url);
        $parsedExpected = parse_url($expected);

        if (! is_array($parsedActual) || ! is_array($parsedExpected)) {
            return false;
        }

        $actualScheme = strtolower((string) ($parsedActual['scheme'] ?? ''));
        $expectedScheme = strtolower((string) ($parsedExpected['scheme'] ?? 'http'));
        $actualHost = strtolower((string) ($parsedActual['host'] ?? ''));
        $expectedHost = strtolower((string) ($parsedExpected['host'] ?? ''));
        $actualPort = (int) ($parsedActual['port'] ?? ($actualScheme === 'https' ? 443 : 80));
        $expectedPort = (int) ($parsedExpected['port'] ?? ($expectedScheme === 'https' ? 443 : 80));
        $actualPath = '/'.ltrim((string) ($parsedActual['path'] ?? ''), '/');
        $expectedPath = '/'.ltrim((string) ($parsedExpected['path'] ?? '/login'), '/');

        return $actualScheme === $expectedScheme
            && $actualHost === $expectedHost
            && $actualPort === $expectedPort
            && $actualPath === $expectedPath;
    }

    private function sanitizeOrigUrl(string $url): string
    {
        $fallback = route('mahasiswa.dashboard');
        $trimmed = trim($url);
        if ($trimmed === '') {
            return $fallback;
        }

        $parsed = parse_url($trimmed);
        if (! is_array($parsed)) {
            return $fallback;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return $fallback;
        }

        // Redirect OS captive portal probe URLs directly to the student web dashboard
        $probeHosts = [
            'www.msftconnecttest.com',
            'msftconnecttest.com',
            'www.msftncsi.com',
            'connectivitycheck.gstatic.com',
            'connectivitycheck.android.com',
            'clients3.google.com',
            'captive.apple.com',
            'detectportal.firefox.com',
            'neverssl.com',
            '192.168.50.1',
        ];
        if (in_array($host, $probeHosts, true)) {
            return $fallback;
        }

        return $trimmed;
    }
}
