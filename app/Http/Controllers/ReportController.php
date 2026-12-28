<?php

namespace App\Http\Controllers;

use App\Models\DailyAttendance;
use App\Models\LabRule;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$preset, $from, $to] = $this->resolveRange($request);
        $rows = $this->buildRows($request, $from, $to);
        $rule = LabRule::current();

        return view('reports.index', compact('preset', 'from', 'to', 'rows', 'rule'));
    }

    public function csv(Request $request): StreamedResponse
    {
        [$preset, $from, $to] = $this->resolveRange($request);
        $rows = $this->buildRows($request, $from, $to);
        $filename = "laporan-monsi-{$from->format('Ymd')}-{$to->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'NIM', 'Nama', 'Status Akademik', 'Tahap',
                'Hari Hadir', 'Hari Tuntas', 'Total Jam Lab',
                'Rata-rata Fokus (%)', 'Progres Skripsi (%)', 'Target Jadwal (%)', 'Status Jadwal',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, array_map([$this, 'safeCsvCell'], [
                    $r['student']->nim,
                    $r['student']->user->name,
                    $r['student']->academicStatusLabel(),
                    $r['student']->stageLabel(),
                    $r['present_days'],
                    $r['full_days'],
                    $r['total_hours'],
                    $r['avg_focus'],
                    $r['progress']['actual'],
                    $r['progress']['expected'],
                    $r['progress']['is_behind'] ? 'Terlambat' : 'Sesuai jadwal',
                ]));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvCell(mixed $value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    private function resolveRange(Request $request): array
    {
        $preset = $request->query('preset', 'month');
        $today = today();

        if ($preset === 'week') {
            return ['week', $today->copy()->startOfWeek(), $today->copy()];
        }
        if ($preset === '6months') {
            return ['6months', $today->copy()->subMonths(6)->startOfDay(), $today->copy()];
        }
        if ($preset === 'custom' && $request->filled('from') && $request->filled('to')) {
            $from = Carbon::parse($request->query('from'))->startOfDay();
            $to = Carbon::parse($request->query('to'))->startOfDay();
            if ($to->lt($from)) {
                [$from, $to] = [$to, $from];
            }

            return ['custom', $from, $to];
        }

        return ['month', $today->copy()->startOfMonth(), $today->copy()];
    }

    private function buildRows(Request $request, Carbon $from, Carbon $to): array
    {
        $user = $request->user();
        $query = $user->isAdmin()
            ? Student::with(['user', 'supervisors.user'])->where('approval_status', 'approved')
            : $user->supervisor->students()->with(['user', 'supervisors.user'])->where('approval_status', 'approved');

        $students = $query->orderBy('nim')->get();
        $attendances = DailyAttendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->groupBy('student_id');

        $rows = [];
        foreach ($students as $student) {
            $list = $attendances->get($student->id, collect());
            $presentDays = $list->filter(fn ($a) => $a->total_presence_minutes >= 60 || $a->status === 'hadir_penuh')->count();
            $fullDays = $list->where('status', 'hadir_penuh')->count();
            $totalMinutes = (int) $list->sum('total_presence_minutes');
            $withActivity = $list->where('total_presence_minutes', '>', 0);
            $avgFocus = $withActivity->isNotEmpty() ? (int) round($withActivity->avg('focus_score')) : 100;

            $rows[] = [
                'student' => $student,
                'present_days' => $presentDays,
                'full_days' => $fullDays,
                'total_hours' => round($totalMinutes / 60, 1),
                'avg_focus' => $avgFocus,
                'progress' => $student->progressSummary(),
            ];
        }

        return $rows;
    }
}
