<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\Student;
use App\Services\RadiusSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CaptivePortalController extends Controller
{
    public function show(Request $request): View
    {
        return view('portal.login', [
            'mac' => $request->query('mac', ''),
            'ip' => $request->query('ip', $request->ip()),
            'linkLoginOnly' => $request->query('link-login-only', ''),
            'linkOrig' => $request->query('link-orig', route('mahasiswa.dashboard')),
            'mikrotikError' => $request->query('error', ''),
        ]);
    }

    public function authenticate(Request $request, RadiusSyncService $radiusService): View|RedirectResponse
    {
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
            'daily_goal' => ['nullable', 'string', 'max:255'],
            'link_login_only' => ['nullable', 'string'],
            'link_orig' => ['nullable', 'string'],
            'mac' => ['nullable', 'string'],
        ]);

        $student = Student::with('user')->where('nim', trim($data['nim']))->first();

        if (! $student || ! $student->user || ! Hash::check($data['password'], $student->user->password)) {
            return back()->withInput($request->only('nim', 'daily_goal'))
                ->withErrors(['nim' => 'NIM atau password Wi-Fi salah.']);
        }

        if ($student->approval_status !== 'approved' || ! $student->wifi_active) {
            return back()->withInput($request->only('nim'))
                ->withErrors(['nim' => 'Akun Wi-Fi belum aktif atau masih menunggu persetujuan admin/dosen.']);
        }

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

        // If invoked from real MikroTik Hotspot, forward credentials to MikroTik Hotspot login endpoint
        if (! empty($data['link_login_only'])) {
            return view('portal.mikrotik_handoff', [
                'linkLoginOnly' => $data['link_login_only'],
                'linkOrig' => $data['link_orig'] ?: route('mahasiswa.dashboard'),
                'username' => $student->nim,
                'password' => $data['password'],
            ]);
        }

        // Local preview mode (before physical MikroTik arrives)
        Auth::login($student->user);
        $request->session()->regenerate();

        return redirect()->route('mahasiswa.dashboard')
            ->with('status', 'Login Captive Portal berhasil (mode simulasi lokal). Target harian tersimpan.');
    }
}
