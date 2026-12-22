<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\DomainCategory;
use App\Models\LabRule;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use App\Services\AdGuardSyncService;
use App\Services\RadiusSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(RadiusSyncService $radiusService): View
    {
        $rule = LabRule::current();
        $liveSessions = $radiusService->getLiveSessions();

        $stats = [
            'total_students' => Student::where('approval_status', 'approved')->count(),
            'pending_students' => Student::where('approval_status', 'pending')->count(),
            'online_now' => $liveSessions->count(),
            'today_full' => DailyAttendance::whereDate('date', today())->where('status', 'hadir_penuh')->count(),
            'today_partial' => DailyAttendance::whereDate('date', today())->where('status', 'kurang_jam')->count(),
            'total_supervisors' => Supervisor::count(),
        ];

        $pendingStudents = Student::with(['user', 'supervisors.user'])
            ->where('approval_status', 'pending')
            ->latest()
            ->get();

        $todayAttendances = DailyAttendance::with(['student.user', 'student.supervisors.user'])
            ->whereDate('date', today())
            ->orderByDesc('total_presence_minutes')
            ->get();

        $chart = DailyAttendance::dailyHeadcountChart(null, 14);

        return view('admin.dashboard', compact('rule', 'liveSessions', 'stats', 'pendingStudents', 'todayAttendances', 'chart'));
    }

    public function students(): View
    {
        $students = Student::with(['user', 'supervisors.user'])
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('nim')
            ->get();
        $supervisors = Supervisor::with('user')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        return view('admin.students', compact('students', 'supervisors'));
    }

    public function storeStudent(Request $request, RadiusSyncService $radiusService): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nim' => ['required', 'string', 'max:30', 'unique:students,nim'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'prodi' => ['nullable', Rule::in(Student::PRODI_LIST)],
            'angkatan' => ['required', 'integer', 'min:2018', 'max:2030'],
            'thesis_title' => ['nullable', 'string', 'max:255'],
            'supervisor_id' => ['required', 'exists:supervisors,id'],
            'wifi_password' => ['required', 'string', 'min:6'],
            'max_devices' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $student = DB::transaction(function () use ($request, $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['wifi_password']),
                'role' => 'mahasiswa',
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'nim' => trim($data['nim']),
                'prodi' => $data['prodi'] ?? Student::PRODI_LIST[0],
                'angkatan' => $data['angkatan'],
                'thesis_title' => $data['thesis_title'] ?? null,
                'current_stage' => 'proposal',
                'approval_status' => 'approved',
                'wifi_active' => true,
                'max_devices' => $data['max_devices'],
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $student->supervisors()->attach($data['supervisor_id'], ['role' => 'pembimbing_1']);

            return $student;
        });

        $radiusService->syncStudent($student, $data['wifi_password']);

        return back()->with('status', "Mahasiswa {$data['name']} ({$data['nim']}) ditambahkan dan akun Wi-Fi disinkronkan ke FreeRADIUS.");
    }

    public function approveStudent(Request $request, Student $student, RadiusSyncService $radiusService): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'wifi_password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($data['action'] === 'approve') {
            $student->update([
                'approval_status' => 'approved',
                'wifi_active' => true,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $wifiPass = ($data['wifi_password'] ?? null) ?: $student->nim;
            $radiusService->syncStudent($student, $wifiPass);

            return back()->with('status', "Akun {$student->user->name} disetujui. Password awal Wi-Fi: {$wifiPass}.");
        }

        $student->update([
            'approval_status' => 'rejected',
            'wifi_active' => false,
        ]);
        $radiusService->syncStudent($student);

        return back()->with('status', "Pendaftaran {$student->user->name} ditolak.");
    }

    public function toggleWifi(Student $student, RadiusSyncService $radiusService): RedirectResponse
    {
        if (($student->academic_status ?? 'aktif') !== 'aktif' && ! $student->wifi_active) {
            return back()->withErrors(['status' => "Status {$student->nim} adalah {$student->academicStatusLabel()}. Ubah ke Aktif dulu sebelum menyalakan Wi-Fi."]);
        }

        $student->update(['wifi_active' => ! $student->wifi_active]);
        $radiusService->syncStudent($student);

        $state = $student->wifi_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akses Wi-Fi {$student->nim} {$state}.");
    }

    public function updateAcademicStatus(Request $request, Student $student, RadiusSyncService $radiusService): RedirectResponse
    {
        $data = $request->validate([
            'academic_status' => ['required', 'in:'.implode(',', array_keys(Student::ACADEMIC_STATUSES))],
        ]);

        $newStatus = $data['academic_status'];
        $wifiActive = $newStatus === 'aktif'
            ? ($student->approval_status === 'approved')
            : false;

        $student->update([
            'academic_status' => $newStatus,
            'wifi_active' => $wifiActive,
        ]);
        $radiusService->syncStudent($student);

        $label = Student::ACADEMIC_STATUSES[$newStatus];
        $wifiNote = $wifiActive ? 'Wi-Fi aktif kembali.' : 'Akses Wi-Fi otomatis dinonaktifkan di FreeRADIUS.';

        return back()->with('status', "Status {$student->user->name} ({$student->nim}) diubah ke {$label}. {$wifiNote}");
    }

    public function resetMacs(Student $student): RedirectResponse
    {
        $student->update(['registered_macs' => []]);

        return back()->with('status', "Daftar MAC perangkat {$student->nim} direset.");
    }

    public function supervisors(): View
    {
        $supervisors = Supervisor::with('user')
            ->withCount('students')
            ->orderByDesc('id')
            ->get();

        return view('admin.supervisors', compact('supervisors'));
    }

    public function storeSupervisor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'nidn' => ['nullable', 'string', 'max:30', 'unique:supervisors,nidn'],
            'department' => ['required', Rule::in(Student::PRODI_LIST)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'role' => 'dosen',
                'is_active' => true,
                'must_change_password' => true,
            ]);

            Supervisor::create([
                'user_id' => $user->id,
                'nidn' => ($data['nidn'] ?? null) ?: null,
                'department' => $data['department'],
                'phone' => ($data['phone'] ?? null) ?: null,
            ]);

            return $user;
        });

        return back()->with('status', "Dosen {$user->name} ditambahkan. Login: {$user->email} / {$data['password']}.");
    }

    public function toggleSupervisor(Supervisor $supervisor): RedirectResponse
    {
        $user = $supervisor->user;
        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akun dosen {$user->name} {$state}.");
    }

    public function resetSupervisorPassword(Request $request, Supervisor $supervisor): RedirectResponse
    {
        $data = $request->validate([
            'new_password' => ['nullable', 'string', 'min:6', 'max:50'],
        ]);

        $newPass = ($data['new_password'] ?? null) ?: 'dosen'.random_int(1000, 9999);
        $supervisor->user->update([
            'password' => Hash::make($newPass),
            'must_change_password' => true,
        ]);

        return back()->with('status', "Password baru {$supervisor->user->name} ({$supervisor->user->email}): {$newPass}. Catat dan berikan ke dosen.");
    }

    public function rules(): View
    {
        $rule = LabRule::current();

        return view('admin.rules', compact('rule'));
    }

    public function updateRules(Request $request, RadiusSyncService $radiusService): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'active_days' => ['required', 'array', 'min:1'],
            'active_days.*' => ['integer', 'between:1,7'],
            'min_presence_minutes' => ['required', 'integer', 'min:30', 'max:960'],
            'min_active_minutes' => ['required', 'integer', 'min:15', 'max:960'],
            'min_weekly_minutes' => ['required', 'integer', 'min:60', 'max:4800'],
            'idle_timeout_minutes' => ['required', 'integer', 'min:15', 'max:240'],
            'max_devices_per_student' => ['required', 'integer', 'min:1', 'max:5'],
            'absent_alert_days' => ['required', 'integer', 'min:1', 'max:14'],
            'block_distractions' => ['nullable', 'boolean'],
        ]);

        $rule = LabRule::current();
        $rule->update([
            'name' => $data['name'],
            'active_days' => array_map('intval', $data['active_days']),
            'min_presence_minutes' => $data['min_presence_minutes'],
            'min_active_minutes' => $data['min_active_minutes'],
            'min_weekly_minutes' => $data['min_weekly_minutes'],
            'idle_timeout_minutes' => $data['idle_timeout_minutes'],
            'max_devices_per_student' => $data['max_devices_per_student'],
            'absent_alert_days' => $data['absent_alert_days'],
            'block_distractions' => $request->boolean('block_distractions'),
        ]);

        Student::where('approval_status', 'approved')->each(function (Student $s) use ($radiusService) {
            $radiusService->syncStudent($s);
        });

        return back()->with('status', 'Aturan lab diperbarui dan disinkronkan ke FreeRADIUS.');
    }

    public function domains(): View
    {
        $domains = DomainCategory::orderBy('category')->orderBy('domain_pattern')->get();

        return view('admin.domains', compact('domains'));
    }

    public function storeDomain(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'domain_pattern' => ['required', 'string', 'max:150', 'unique:domain_categories,domain_pattern'],
            'label' => ['required', 'string', 'max:100'],
            'category' => ['required', 'in:productive,neutral,distraction'],
            'block_during_lab' => ['nullable', 'boolean'],
        ]);

        DomainCategory::create([
            'domain_pattern' => strtolower(trim($data['domain_pattern'])),
            'label' => $data['label'],
            'category' => $data['category'],
            'block_during_lab' => $request->boolean('block_during_lab'),
        ]);

        return back()->with('status', "Domain {$data['domain_pattern']} ditambahkan.");
    }

    public function deleteDomain(DomainCategory $domain): RedirectResponse
    {
        $domain->delete();

        return back()->with('status', 'Domain dihapus.');
    }

    public function triggerSync(RadiusSyncService $radiusService, AdGuardSyncService $adGuardService): RedirectResponse
    {
        $updated = $radiusService->syncDailyAttendance();
        $dns = $adGuardService->syncQueryLog();
        $alerts = $radiusService->notifyAbsentStudents();

        return back()->with('status', "Sinkronisasi selesai: {$updated} presensi diperbarui, DNS ({$dns['status']}: {$dns['synced']} log), {$alerts} alert baru.");
    }
}
