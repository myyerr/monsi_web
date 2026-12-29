<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use App\Services\FcmPushService;
use App\Services\RadiusSyncService;
use App\Services\RegistrationApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($data['identifier']);
        $throttleKey = 'web-login:'.strtolower($identifier).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "Terlalu banyak percobaan gagal. Coba lagi dalam {$seconds} detik."]);
        }

        $user = User::where('email', $identifier)->first();

        if (! $user) {
            $student = Student::where('nim', $identifier)->with('user')->first();
            $user = $student?->user;
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 300);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Email/NIM atau password tidak cocok.']);
        }

        if (! $user->is_active) {
            return back()->withErrors(['identifier' => 'Akun dinonaktifkan oleh admin lab.']);
        }

        if ($user->isMahasiswa() && $user->student) {
            $status = $user->student->approval_status;
            if ($status === 'pending') {
                return back()
                    ->withInput($request->only('identifier'))
                    ->withErrors(['identifier' => 'Pendaftaran Anda masih menunggu persetujuan dosen pembimbing / admin lab.']);
            }
            if ($status === 'awaiting_verification') {
                return redirect()->route('verify.show', ['nim' => $user->student->nim])
                    ->withErrors(['code' => 'Pendaftaran sudah disetujui! Masukkan kode verifikasi 6 digit dari email kampus Anda untuk mengaktifkan akun.']);
            }
            if ($status === 'rejected') {
                $reason = $user->student->rejection_reason ? " Alasan: {$user->student->rejection_reason}" : '';

                return back()
                    ->withInput($request->only('identifier'))
                    ->withErrors(['identifier' => "Pendaftaran Anda ditolak.{$reason} Silakan daftar ulang setelah memperbaiki data."]);
            }
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    public function showRegister(): View
    {
        $supervisors = Supervisor::with('user')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        $emailDomain = (string) config('monitoring.student_email_domain', 'student.trunojoyo.ac.id');

        return view('auth.register', compact('supervisors', 'emailDomain'));
    }

    public function register(Request $request): RedirectResponse
    {
        $throttleKey = 'web-register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            return back()->withInput()->withErrors(['nim' => 'Terlalu banyak percobaan pendaftaran. Coba lagi beberapa menit lagi.']);
        }
        RateLimiter::hit($throttleKey, 600);

        $domain = strtolower((string) config('monitoring.student_email_domain', 'student.trunojoyo.ac.id'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nim' => ['required', 'regex:/^[0-9]{6,20}$/'],
            'email' => ['required', 'email', 'max:150'],
            'prodi' => ['nullable', Rule::in(Student::PRODI_LIST)],
            'angkatan' => ['required', 'integer', 'min:2018', 'max:2030'],
            'thesis_title' => ['nullable', 'string', 'max:255'],
            'supervisor_id' => ['required', 'exists:supervisors,id'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'nim.regex' => 'NIM harus berupa angka 6 sampai 20 digit.',
        ]);

        $nim = trim($data['nim']);
        $email = strtolower(trim($data['email']));
        $expectedEmail = "{$nim}@{$domain}";

        if ($email !== $expectedEmail) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => "Email wajib menggunakan akun kampus resmi sesuai NIM: {$expectedEmail}"]);
        }

        // Allow clean re-registration if previous application for same NIM/email was rejected
        $existingStudent = Student::with('user')->where('nim', $nim)->first();
        if ($existingStudent && $existingStudent->approval_status !== 'rejected') {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['nim' => 'NIM ini sudah terdaftar. Jika sudah disetujui, buka halaman Aktivasi Kode Verifikasi.']);
        }

        $existingEmailUser = User::with('student')->where('email', $email)->first();
        if ($existingEmailUser && (! $existingEmailUser->student || $existingEmailUser->student->approval_status !== 'rejected')) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Email kampus ini sudah digunakan.']);
        }

        $student = DB::transaction(function () use ($data, $nim, $email, $existingStudent, $existingEmailUser) {
            if ($existingStudent && $existingStudent->approval_status === 'rejected') {
                $existingStudent->user?->delete();
            } elseif ($existingEmailUser && $existingEmailUser->student?->approval_status === 'rejected') {
                $existingEmailUser->delete();
            }

            $user = User::create([
                'name' => trim($data['name']),
                'email' => $email,
                'password' => Hash::make($data['password']),
                'role' => 'mahasiswa',
                'is_active' => true,
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'nim' => $nim,
                'prodi' => $data['prodi'] ?? Student::PRODI_LIST[0],
                'angkatan' => $data['angkatan'],
                'thesis_title' => ($data['thesis_title'] ?? null) ?: null,
                'current_stage' => 'proposal',
                'approval_status' => 'pending',
                'wifi_active' => false,
                'pending_wifi_secret' => Crypt::encryptString($data['password']),
                'max_devices' => 2,
            ]);

            $student->supervisors()->attach($data['supervisor_id'], ['role' => 'pembimbing_1']);

            return $student->load('user');
        });

        $supervisor = Supervisor::with('user')->find($data['supervisor_id']);
        if ($supervisor) {
            $notifTitle = "Pendaftaran Baru: {$student->user->name}";
            $notifBody = "{$student->user->name} ({$student->nim}) mendaftar sebagai mahasiswa bimbingan dan menunggu persetujuan.";

            AppNotification::create([
                'user_id' => $supervisor->user_id,
                'type' => 'new_registration',
                'title' => $notifTitle,
                'body' => $notifBody,
                'payload' => ['student_id' => $student->id, 'nim' => $student->nim],
            ]);

            app(FcmPushService::class)->sendToUser($supervisor->user, $notifTitle, $notifBody, [
                'type' => 'new_registration',
                'student_id' => $student->id,
            ]);
        }

        return redirect()->route('verify.show', ['nim' => $student->nim])
            ->with('status', "Pendaftaran terkirim ke dosen pembimbing. Setelah disetujui, kode verifikasi 6 digit akan dikirim otomatis ke {$email}.");
    }

    public function showVerify(Request $request): View
    {
        $nim = trim((string) $request->query('nim', old('nim', '')));
        $student = $nim !== '' ? Student::with('user')->where('nim', $nim)->first() : null;

        return view('auth.verify_email', [
            'nim' => $nim,
            'student' => $student,
        ]);
    }

    public function verifyEmail(
        Request $request,
        RegistrationApprovalService $approvalService,
        RadiusSyncService $radiusService
    ): RedirectResponse {
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'code' => ['required', 'digits:6'],
        ], [
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 digit angka.',
        ]);

        $nim = trim($data['nim']);
        $throttleKey = 'verify-otp:'.strtolower($nim).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($throttleKey) / 60));

            return back()->withInput($request->only('nim'))
                ->withErrors(['code' => "Terlalu banyak percobaan salah. Coba lagi dalam {$minutes} menit."]);
        }

        $student = Student::with('user')->where('nim', $nim)->first();
        if (! $student) {
            RateLimiter::hit($throttleKey, 900);

            return back()->withInput($request->only('nim'))
                ->withErrors(['nim' => 'NIM tidak ditemukan dalam sistem.']);
        }

        $result = $approvalService->verifyCodeAndActivate($student, $data['code'], $radiusService);
        if (! $result['ok']) {
            RateLimiter::hit($throttleKey, 900);

            return back()->withInput($request->only('nim'))
                ->withErrors(['code' => $result['error']]);
        }

        RateLimiter::clear($throttleKey);

        return redirect()->route('portal.show', ['nim' => $student->nim])
            ->with('status', 'Email kampus berhasil diverifikasi! Akun dan akses Wi-Fi lab sudah aktif. Silakan login Wi-Fi lab terlebih dahulu.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function redirectByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'dosen' => redirect()->route('dosen.dashboard'),
            default => redirect()->route('mahasiswa.dashboard'),
        };
    }
}
