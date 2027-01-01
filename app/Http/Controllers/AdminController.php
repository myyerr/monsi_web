<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\DnsActivityLog;
use App\Models\DomainCategory;
use App\Models\LabRule;
use App\Models\Student;
use App\Models\StudentLeave;
use App\Models\Supervisor;
use App\Models\User;
use App\Services\AchievementService;
use App\Services\AdGuardSyncService;
use App\Services\MonitoringAutoSyncService;
use App\Services\RadiusSyncService;
use App\Services\RegistrationApprovalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(
        Request $request,
        RadiusSyncService $radiusService,
        MonitoringAutoSyncService $autoSync
    ): View {
        $autoSync->syncIfStale();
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
            ->whereIn('approval_status', ['pending', 'awaiting_verification'])
            ->latest()
            ->get();

        $todayAttendances = DailyAttendance::with(['student.user', 'student.supervisors.user'])
            ->whereDate('date', today())
            ->orderByDesc('total_presence_minutes')
            ->get();

        $labCalendar = DailyAttendance::labMonthlyCalendar(null, $request->query('month'));

        return view('admin.dashboard', compact('rule', 'liveSessions', 'stats', 'pendingStudents', 'todayAttendances', 'labCalendar'));
    }

    public function students(Request $request): View
    {
        $statusFilter = (string) $request->query('status', '');
        $prodiFilter = (string) $request->query('prodi', '');
        $search = trim((string) $request->query('q', ''));

        $query = Student::with(['user', 'supervisors.user']);

        if ($statusFilter === 'pending') {
            $query->whereIn('approval_status', ['pending', 'awaiting_verification']);
        } elseif (array_key_exists($statusFilter, Student::ACADEMIC_STATUSES)) {
            $query->where('approval_status', 'approved')
                ->where('academic_status', $statusFilter);
        }

        if ($prodiFilter !== '' && in_array($prodiFilter, Student::PRODI_LIST, true)) {
            $query->where('prodi', $prodiFilter);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(nim) LIKE ?', [$needle])
                    ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(name) LIKE ? OR LOWER(email) LIKE ?', [$needle, $needle]));
            });
        }

        $students = $query
            ->orderByRaw("CASE
                WHEN approval_status = 'pending' THEN 0
                WHEN approval_status = 'awaiting_verification' THEN 1
                WHEN academic_status = 'aktif' THEN 2
                WHEN academic_status = 'cuti' THEN 3
                WHEN academic_status = 'lulus' THEN 4
                ELSE 5 END")
            ->orderBy('nim')
            ->get();

        $supervisors = Supervisor::with('user')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get();

        return view('admin.students', compact('students', 'supervisors', 'statusFilter', 'prodiFilter', 'search'));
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

    public function approveStudent(
        Request $request,
        Student $student,
        RadiusSyncService $radiusService,
        RegistrationApprovalService $approvalService
    ): RedirectResponse {
        $data = $request->validate([
            'action' => ['required', 'in:approve,resend,reject'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (in_array($data['action'], ['approve', 'resend'], true)) {
            $res = $approvalService->approveAndSendCode($student, $request->user());

            return back()->with('status', $res['message']);
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            return back()->withErrors(['reason' => 'Alasan penolakan wajib diisi agar dikirim ke email mahasiswa.']);
        }

        $res = $approvalService->rejectWithReason($student, $request->user(), $reason, $radiusService);

        return back()->with('status', $res['message']);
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

    public function updateStudent(Request $request, Student $student, RadiusSyncService $radiusService): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nim' => ['required', 'string', 'max:30', Rule::unique('students', 'nim')->ignore($student->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($student->user_id)],
            'prodi' => ['required', Rule::in(Student::PRODI_LIST)],
            'angkatan' => ['required', 'integer', 'min:2018', 'max:2030'],
            'thesis_title' => ['nullable', 'string', 'max:255'],
            'supervisor_id' => ['nullable', 'exists:supervisors,id'],
            'max_devices' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $oldNim = $student->nim;
        $newNim = trim($data['nim']);

        DB::transaction(function () use ($student, $data, $newNim) {
            $student->user->update([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
            ]);

            $student->update([
                'nim' => $newNim,
                'prodi' => $data['prodi'],
                'angkatan' => $data['angkatan'],
                'thesis_title' => ($data['thesis_title'] ?? null) ?: null,
                'max_devices' => $data['max_devices'],
            ]);

            if (! empty($data['supervisor_id'])) {
                $student->supervisors()->sync([$data['supervisor_id'] => ['role' => 'pembimbing_1']]);
            }
        });

        if ($oldNim !== $newNim && Schema::hasTable('radcheck')) {
            DB::table('radcheck')->where('username', $oldNim)->update(['username' => $newNim]);
            if (Schema::hasTable('radreply')) {
                DB::table('radreply')->where('username', $oldNim)->update(['username' => $newNim]);
            }
        }
        $radiusService->syncStudent($student->fresh());

        return back()->with('status', "Data mahasiswa {$data['name']} ({$newNim}) diperbarui.");
    }

    public function destroyStudent(Student $student): RedirectResponse
    {
        $name = $student->user->name;
        $nim = $student->nim;

        if (Schema::hasTable('radcheck')) {
            DB::table('radcheck')->where('username', $nim)->delete();
        }
        if (Schema::hasTable('radreply')) {
            DB::table('radreply')->where('username', $nim)->delete();
        }

        $student->user->delete();

        return back()->with('status', "Akun mahasiswa {$name} ({$nim}) dan akses Wi-Fi berhasil dihapus.");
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
        if (! $user->is_active) {
            $user->tokens()->delete();
        }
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
        $supervisor->user->tokens()->delete();

        return back()->with('status', "Password baru {$supervisor->user->name} ({$supervisor->user->email}): {$newPass}. Catat dan berikan ke dosen.");
    }

    public function updateSupervisor(Request $request, Supervisor $supervisor): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($supervisor->user_id)],
            'nidn' => ['nullable', 'string', 'max:30', Rule::unique('supervisors', 'nidn')->ignore($supervisor->id)],
            'department' => ['required', Rule::in(Student::PRODI_LIST)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        DB::transaction(function () use ($supervisor, $data) {
            $supervisor->user->update([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
            ]);

            $supervisor->update([
                'nidn' => ($data['nidn'] ?? null) ?: null,
                'department' => $data['department'],
                'phone' => ($data['phone'] ?? null) ?: null,
            ]);
        });

        return back()->with('status', "Data dosen {$data['name']} diperbarui.");
    }

    public function destroySupervisor(Supervisor $supervisor): RedirectResponse
    {
        $name = $supervisor->user->name;
        $supervisor->user->delete();

        return back()->with('status', "Akun dosen {$name} berhasil dihapus.");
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
            'min_presence_hours' => ['nullable', 'numeric', 'min:0.5', 'max:16'],
            'min_active_hours' => ['nullable', 'numeric', 'min:0.25', 'max:16'],
            'min_weekly_hours' => ['nullable', 'numeric', 'min:1', 'max:80'],
            'idle_timeout_hours' => ['nullable', 'numeric', 'min:0.25', 'max:4'],
            'min_presence_minutes' => ['nullable', 'integer', 'min:30', 'max:960'],
            'min_active_minutes' => ['nullable', 'integer', 'min:15', 'max:960'],
            'min_weekly_minutes' => ['nullable', 'integer', 'min:60', 'max:4800'],
            'idle_timeout_minutes' => ['nullable', 'integer', 'min:15', 'max:240'],
            'max_devices_per_student' => ['required', 'integer', 'min:1', 'max:5'],
            'absent_alert_days' => ['required', 'integer', 'min:1', 'max:14'],
            'block_distractions' => ['nullable', 'boolean'],
        ]);

        $rule = LabRule::current();
        $minPresenceMinutes = isset($data['min_presence_hours'])
            ? (int) round((float) $data['min_presence_hours'] * 60)
            : (int) ($data['min_presence_minutes'] ?? $rule->min_presence_minutes);
        $minActiveMinutes = isset($data['min_active_hours'])
            ? (int) round((float) $data['min_active_hours'] * 60)
            : (int) ($data['min_active_minutes'] ?? $rule->min_active_minutes);
        $minWeeklyMinutes = isset($data['min_weekly_hours'])
            ? (int) round((float) $data['min_weekly_hours'] * 60)
            : (int) ($data['min_weekly_minutes'] ?? $rule->min_weekly_minutes);
        $idleTimeoutMinutes = isset($data['idle_timeout_hours'])
            ? (int) round((float) $data['idle_timeout_hours'] * 60)
            : (int) ($data['idle_timeout_minutes'] ?? $rule->idle_timeout_minutes);

        $rule->update([
            'name' => $data['name'],
            'active_days' => array_map('intval', $data['active_days']),
            'min_presence_minutes' => max(30, min(960, $minPresenceMinutes)),
            'min_active_minutes' => max(15, min(960, $minActiveMinutes)),
            'min_weekly_minutes' => max(60, min(4800, $minWeeklyMinutes)),
            'idle_timeout_minutes' => max(15, min(240, $idleTimeoutMinutes)),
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

    public function studentDetail(
        Request $request,
        Student $student,
        AchievementService $achievementService,
        MonitoringAutoSyncService $autoSync
    ): View {
        $autoSync->syncIfStale();
        $rule = LabRule::current();
        $student->load(['user', 'supervisors.user', 'badges']);

        $attendances = DailyAttendance::with(['notes.supervisor.user'])
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(14)
            ->get();

        $rawDnsDate = (string) $request->query('dns_date', '');
        try {
            $dnsDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDnsDate)
                ? Carbon::createFromFormat('Y-m-d', $rawDnsDate)->startOfDay()
                : today();
        } catch (\Throwable) {
            $dnsDate = today();
        }

        $domainCategories = DomainCategory::all();
        $dnsLogs = DnsActivityLog::where('student_id', $student->id)
            ->whereDate('date', $dnsDate->toDateString())
            ->orderByDesc('last_seen_at')
            ->orderByDesc('updated_at')
            ->limit(150)
            ->get()
            ->filter(fn ($d) => ! AdGuardSyncService::isNoiseDomain((string) $d->domain, $domainCategories))
            ->take(100)
            ->values()
            ->map(function ($d) use ($domainCategories) {
                $d->is_primary = AdGuardSyncService::isPrimaryDisplayDomain((string) $d->domain, $domainCategories);

                return $d;
            });

        $leaves = StudentLeave::where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(10)
            ->get();

        $todayLeave = $leaves->first(fn ($lv) => $lv->status === 'approved' && $lv->date?->isToday());

        $lineChart = DailyAttendance::studentLineChart($student, (string) $request->query('range', 'month'));
        $progress = $student->progressSummary();
        $tieredBadges = $achievementService->tieredProgress($student);

        return view('dosen.student_detail', [
            'student' => $student,
            'rule' => $rule,
            'attendances' => $attendances,
            'todayLeave' => $todayLeave,
            'dnsLogs' => $dnsLogs,
            'dnsDate' => $dnsDate,
            'leaves' => $leaves,
            'lineChart' => $lineChart,
            'progress' => $progress,
            'tieredBadges' => $tieredBadges,
            'backUrl' => route('admin.students'),
            'backLabel' => 'Kembali ke daftar mahasiswa',
            'studentShowUrl' => route('admin.students.show', $student),
            'progressActionUrl' => route('admin.students.progress', $student),
            'canAddNote' => false,
        ]);
    }

    public function updateStudentProgress(Request $request, Student $student, AchievementService $achievementService): RedirectResponse
    {
        $data = $request->validate([
            'current_stage' => ['nullable', 'in:'.implode(',', array_keys(Student::STAGES))],
            'lab_start_date' => ['nullable', 'date'],
            'target_finish_date' => ['nullable', 'date', 'after_or_equal:lab_start_date'],
        ]);

        $oldStage = Student::normalizeStage($student->current_stage);
        $newStage = $data['current_stage'] ?? $oldStage;

        $student->update([
            'current_stage' => $newStage,
            'lab_start_date' => $data['lab_start_date'] ?? $student->lab_start_date,
            'target_finish_date' => $data['target_finish_date'] ?? $student->target_finish_date,
        ]);

        if ($newStage !== $oldStage) {
            $student->loadMissing(['user', 'supervisors']);
            $achievementService->handleStageAdvance($student, $oldStage, $newStage);
        }

        return back()->with('status', "Tahap skripsi {$student->user->name} diperbarui ke {$student->stageLabel()}.");
    }

    public function triggerSync(RadiusSyncService $radiusService, AdGuardSyncService $adGuardService): RedirectResponse
    {
        $updated = $radiusService->syncDailyAttendance();
        $dns = $adGuardService->syncQueryLog();
        $alerts = $radiusService->notifyAbsentStudents();

        return back()->with('status', "Sinkronisasi selesai: {$updated} presensi diperbarui, DNS ({$dns['status']}: {$dns['synced']} log), {$alerts} alert baru.");
    }
}
