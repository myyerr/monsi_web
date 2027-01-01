<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\LabRule;
use App\Models\Student;
use App\Services\MonitoringAutoSyncService;
use App\Services\RadiusSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(
        Request $request,
        RadiusSyncService $radiusService,
        MonitoringAutoSyncService $autoSync
    ): View {
        $autoSync->syncIfStale();
        [$preset, $from, $to] = $this->resolveRange($request);
        $studentId = $request->filled('student_id') ? (int) $request->query('student_id') : null;
        $studentOptions = $this->accessibleStudentsQuery($request)->orderBy('nim')->get();
        $selectedStudent = $studentId ? $studentOptions->firstWhere('id', $studentId) : null;
        $rows = $this->buildRows($request, $from, $to, $radiusService, $studentId);
        $rule = LabRule::current();

        return view('reports.index', compact('preset', 'from', 'to', 'rows', 'rule', 'studentOptions', 'studentId', 'selectedStudent'));
    }

    public function csv(
        Request $request,
        RadiusSyncService $radiusService,
        MonitoringAutoSyncService $autoSync
    ): StreamedResponse {
        $autoSync->syncIfStale();
        [$preset, $from, $to] = $this->resolveRange($request);
        $studentId = $request->filled('student_id') ? (int) $request->query('student_id') : null;
        $rows = $this->buildRows($request, $from, $to, $radiusService, $studentId);
        $suffix = ($studentId && count($rows) === 1) ? '-'.$rows[0]['student']->nim : '';
        $filename = "laporan-monsi{$suffix}-{$from->format('Ymd')}-{$to->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'NIM', 'Nama', 'Status Akademik', 'Tahap',
                'Hari Hadir', 'Hari Tuntas', 'Hari Izin/Sakit', 'Detail Izin/Sakit', 'Total Jam Lab',
                'Rata-rata Fokus (%)', 'Progres Skripsi (%)', 'Target Jadwal (%)', 'Status Jadwal',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $this->formatCsvText($r['student']->nim),
                    ...array_map([$this, 'safeCsvCell'], [
                        $r['student']->user->name,
                        $r['student']->academicStatusLabel(),
                        $r['student']->stageLabel(),
                        $r['present_days'],
                        $r['full_days'],
                        $r['leave_days'],
                        $r['leave_detail'] ?: '-',
                        $r['total_hours'],
                        $r['avg_focus'],
                        $r['progress']['actual'],
                        $r['progress']['expected'],
                        $r['progress']['is_behind'] ? 'Terlambat' : 'Sesuai jadwal',
                    ]),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function formatCsvText(mixed $value): string
    {
        $str = trim((string) $value);
        // Prevent Excel from turning long numeric NIMs (e.g. 230411100153) into scientific notation (2.30411E+11)
        if ($str !== '' && ctype_digit($str) && strlen($str) >= 10) {
            return '="'.$str.'"';
        }

        return $this->safeCsvCell($str);
    }

    private function safeCsvCell(mixed $value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    private function accessibleStudentsQuery(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return Student::with(['user', 'supervisors.user'])->where('approval_status', 'approved');
        }

        return $user->supervisor->students()
            ->with(['user', 'supervisors.user'])
            ->where('approval_status', 'approved')
            ->where(function ($q) {
                $q->whereIn('academic_status', ['aktif', 'cuti'])
                    ->orWhereNull('academic_status');
            });
    }

    private function resolveRange(Request $request): array
    {
        $preset = (string) $request->query('preset', 'month');
        $today = today();

        if ($preset === 'today') {
            return ['today', $today->copy(), $today->copy()];
        }
        if ($preset === 'week') {
            return ['week', $today->copy()->startOfWeek(), $today->copy()];
        }
        if ($preset === '6months') {
            return ['6months', $today->copy()->subMonths(6)->startOfDay(), $today->copy()];
        }
        if ($preset === 'custom' && $request->filled('from') && $request->filled('to')) {
            try {
                $from = Carbon::parse($request->query('from'))->startOfDay();
                $to = Carbon::parse($request->query('to'))->startOfDay();
                if ($to->lt($from)) {
                    [$from, $to] = [$to, $from];
                }

                return ['custom', $from, $to];
            } catch (\Throwable) {
                // Fallback to current month
            }
        }

        return ['month', $today->copy()->startOfMonth(), $today->copy()];
    }

    private function buildRows(
        Request $request,
        Carbon $from,
        Carbon $to,
        RadiusSyncService $radiusService,
        ?int $studentId = null
    ): array {
        $query = $this->accessibleStudentsQuery($request);
        if ($studentId !== null) {
            $query->where('students.id', $studentId);
        }

        $students = $query->orderBy('nim')->get();
        $studentIds = $students->pluck('id');
        $attendances = DailyAttendance::whereIn('student_id', $studentIds)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()
            ->groupBy('student_id');

        $approvedLeaves = \App\Models\StudentLeave::whereIn('student_id', $studentIds)
            ->where('status', 'approved')
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()
            ->groupBy('student_id');

        $includesToday = today()->between($from, $to);
        $liveByNim = $includesToday
            ? $radiusService->getLiveSessions($students->pluck('nim'))->keyBy('nim')
            : collect();
        $todayStr = today()->toDateString();

        $rows = [];
        foreach ($students as $student) {
            $list = $attendances->get($student->id, collect());
            $live = $liveByNim->get($student->nim);
            $todayAtt = $list->first(fn ($a) => $a->date->toDateString() === $todayStr);

            $extraTodayMinutes = 0;
            $hasLiveOnlyDay = false;
            if ($live) {
                $recordedToday = (int) ($todayAtt?->total_presence_minutes ?? 0);
                $liveMins = (int) $live->today_total_minutes;
                if ($liveMins > $recordedToday) {
                    $extraTodayMinutes = $liveMins - $recordedToday;
                }
                if ($recordedToday === 0 && $liveMins > 0) {
                    $hasLiveOnlyDay = true;
                }
            }

            $presentDays = $list->filter(fn ($a) => $a->total_presence_minutes > 0 || $a->status === 'hadir_penuh')->count()
                + ($hasLiveOnlyDay ? 1 : 0);
            $fullDays = $list->where('status', 'hadir_penuh')->count();
            $totalMinutes = (int) $list->sum('total_presence_minutes') + $extraTodayMinutes;

            $leaveList = $approvedLeaves->get($student->id, collect());
            $leaveDays = max($leaveList->count(), $list->where('status', 'izin')->count());
            $leaveParts = [];
            $sakitCount = $leaveList->where('type', 'sakit')->count();
            $izinCount = $leaveList->where('type', 'izin')->count();
            $luarCount = $leaveList->where('type', 'bimbingan_luar')->count();
            if ($sakitCount > 0) {
                $leaveParts[] = "{$sakitCount} sakit";
            }
            if ($izinCount > 0) {
                $leaveParts[] = "{$izinCount} izin";
            }
            if ($luarCount > 0) {
                $leaveParts[] = "{$luarCount} bimb. luar";
            }
            $leaveDetail = implode(', ', $leaveParts);

            $focusSamples = $list
                ->filter(fn ($a) => $a->total_presence_minutes > 0 || ($a->productive_hits + $a->neutral_hits + $a->distraction_hits) > 0)
                ->pluck('focus_score')
                ->all();
            if ($hasLiveOnlyDay && $live) {
                $focusSamples[] = (int) $live->focus_score;
            }
            $avgFocus = count($focusSamples) > 0 ? (int) round(array_sum($focusSamples) / count($focusSamples)) : 0;

            $rows[] = [
                'student' => $student,
                'present_days' => $presentDays,
                'full_days' => $fullDays,
                'leave_days' => $leaveDays,
                'leave_detail' => $leaveDetail,
                'total_minutes' => $totalMinutes,
                'total_hours' => round($totalMinutes / 60, 1),
                'avg_focus' => $avgFocus,
                'progress' => $student->progressSummary(),
            ];
        }

        return $rows;
    }
}
