<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\DailyAttendance;
use App\Models\DnsActivityLog;
use App\Models\LabRule;
use App\Models\Student;
use App\Models\StudentLeave;
use App\Models\SupervisorNote;
use App\Services\RadiusSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DosenController extends Controller
{
    public function dashboard(Request $request, RadiusSyncService $radiusService): View
    {
        $supervisor = $request->user()->supervisor;
        $rule = LabRule::current();

        $students = $supervisor
            ? $supervisor->students()->with(['user', 'attendances' => fn ($q) => $q->whereDate('date', '>=', today()->subDays(6))->orderByDesc('date')])->get()
            : collect();

        $approvedStudents = $students->where('approval_status', 'approved')->values();
        $pendingStudents = $students->where('approval_status', 'pending')->values();
        $nims = $approvedStudents->pluck('nim');

        $liveSessions = $radiusService->getLiveSessions($nims);
        $liveNims = $liveSessions->pluck('nim')->all();

        $pendingLeaves = StudentLeave::with('student.user')
            ->whereIn('student_id', $approvedStudents->pluck('id'))
            ->where('status', 'pending')
            ->orderBy('date')
            ->get();

        $notifications = AppNotification::where('user_id', $request->user()->id)
            ->latest()
            ->limit(8)
            ->get();

        $summary = [
            'total' => $approvedStudents->count(),
            'online' => $liveSessions->count(),
            'hadir_penuh' => $approvedStudents->filter(fn ($s) => $s->attendances->firstWhere('date', today())?->status === 'hadir_penuh')->count(),
            'pending_leaves' => $pendingLeaves->count(),
        ];

        return view('dosen.dashboard', compact(
            'supervisor',
            'rule',
            'approvedStudents',
            'pendingStudents',
            'liveSessions',
            'liveNims',
            'pendingLeaves',
            'notifications',
            'summary'
        ));
    }

    public function studentDetail(Request $request, Student $student): View
    {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $student->id)->exists(), 403);

        $rule = LabRule::current();
        $student->load(['user', 'supervisors.user', 'badges']);

        $attendances = DailyAttendance::with(['notes.supervisor.user'])
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(14)
            ->get();

        $dnsLogs = DnsActivityLog::where('student_id', $student->id)
            ->whereDate('date', '>=', today()->subDays(6))
            ->orderByDesc('hit_count')
            ->limit(20)
            ->get();

        $leaves = StudentLeave::where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(10)
            ->get();

        return view('dosen.student_detail', compact('student', 'rule', 'attendances', 'dnsLogs', 'leaves'));
    }

    public function storeNote(Request $request, DailyAttendance $attendance): RedirectResponse
    {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $attendance->student_id)->exists(), 403);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        SupervisorNote::create([
            'daily_attendance_id' => $attendance->id,
            'supervisor_id' => $supervisor->id,
            'note' => trim($data['note']),
        ]);

        AppNotification::create([
            'user_id' => $attendance->student->user_id,
            'type' => 'supervisor_note',
            'title' => "Catatan dari {$request->user()->name}",
            'body' => trim($data['note']),
            'payload' => ['attendance_id' => $attendance->id],
        ]);

        return back()->with('status', 'Catatan bimbingan tersimpan.');
    }

    public function decideLeave(Request $request, StudentLeave $leave): RedirectResponse
    {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $leave->student_id)->exists(), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $leave->update([
            'status' => $data['decision'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        if ($data['decision'] === 'approved') {
            DailyAttendance::upsertForDate($leave->student_id, $leave->date, ['status' => 'izin']);
        }

        return back()->with('status', 'Pengajuan izin diperbarui.');
    }

    public function approveStudent(Request $request, Student $student, RadiusSyncService $radiusService): RedirectResponse
    {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $student->id)->exists(), 403);

        $student->update([
            'approval_status' => 'approved',
            'wifi_active' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $radiusService->syncStudent($student, $student->nim);

        return back()->with('status', "Mahasiswa {$student->user->name} disetujui. Password awal Wi-Fi: {$student->nim}.");
    }
}
