<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($data['identifier']);
        $user = User::where('email', $identifier)->first();

        if (! $user) {
            $student = Student::where('nim', $identifier)->with('user')->first();
            $user = $student?->user;
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Email/NIM atau password tidak cocok.']);
        }

        if (! $user->is_active) {
            return back()->withErrors(['identifier' => 'Akun dinonaktifkan oleh admin lab.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    public function showRegister(): View
    {
        $supervisors = Supervisor::with('user')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        return view('auth.register', compact('supervisors'));
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nim' => ['required', 'string', 'max:30', 'unique:students,nim'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'prodi' => ['nullable', Rule::in(Student::PRODI_LIST)],
            'angkatan' => ['required', 'integer', 'min:2018', 'max:2030'],
            'thesis_title' => ['nullable', 'string', 'max:255'],
            'supervisor_id' => ['required', 'exists:supervisors,id'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'nim' => trim($data['nim']),
            'prodi' => $data['prodi'] ?? Student::PRODI_LIST[0],
            'angkatan' => $data['angkatan'],
            'thesis_title' => $data['thesis_title'] ?? null,
            'current_stage' => 'proposal',
            'approval_status' => 'pending',
            'wifi_active' => false,
            'max_devices' => 2,
        ]);

        $student->supervisors()->attach($data['supervisor_id'], ['role' => 'pembimbing_1']);

        $supervisor = Supervisor::find($data['supervisor_id']);
        if ($supervisor) {
            AppNotification::create([
                'user_id' => $supervisor->user_id,
                'type' => 'new_registration',
                'title' => "Pendaftaran Baru: {$user->name}",
                'body' => "{$user->name} ({$student->nim}) mendaftar sebagai mahasiswa bimbingan dan menunggu persetujuan Wi-Fi lab.",
                'payload' => ['student_id' => $student->id, 'nim' => $student->nim],
            ]);
        }

        // Store initial cleartext password only after approval; keep login available to check status
        Auth::login($user);

        return redirect()->route('mahasiswa.dashboard')
            ->with('status', 'Pendaftaran terkirim. Tunggu persetujuan Admin Lab atau Dosen Pembimbing untuk mengaktifkan Wi-Fi lab.');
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
