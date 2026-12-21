<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\DailyAttendance;
use App\Models\Holiday;
use App\Models\LabRule;
use App\Models\Student;
use App\Models\StudentLeave;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RadiusSyncService
{
    public function syncStudent(Student $student, ?string $plainWifiPassword = null): void
    {
        if (! Schema::hasTable('radcheck') || ! Schema::hasTable('radreply')) {
            return;
        }

        $rule = LabRule::current();

        if ($student->approval_status !== 'approved' || ! $student->wifi_active || ($student->academic_status ?? 'aktif') !== 'aktif') {
            DB::table('radcheck')->where('username', $student->nim)->delete();
            DB::table('radreply')->where('username', $student->nim)->delete();

            return;
        }

        if ($plainWifiPassword !== null && $plainWifiPassword !== '') {
            $this->upsertRadiusAttribute('radcheck', $student->nim, 'Cleartext-Password', ':=', $plainWifiPassword);
        }

        // Clean up Simultaneous-Use in radcheck (enforced natively by MikroTik Hotspot shared-users)
        DB::table('radcheck')->where('username', $student->nim)->where('attribute', 'Simultaneous-Use')->delete();

        $idleSeconds = max(300, (int) $rule->idle_timeout_minutes * 60);
        $this->upsertRadiusAttribute('radreply', $student->nim, 'Idle-Timeout', ':=', (string) $idleSeconds);
    }

    public function getLiveSessions(?Collection $studentNims = null): Collection
    {
        if (! Schema::hasTable('radacct')) {
            return collect();
        }

        $query = DB::table('radacct')
            ->whereNull('acctstoptime')
            ->orderByDesc('acctstarttime');

        if ($studentNims !== null) {
            if ($studentNims->isEmpty()) {
                return collect();
            }
            $query->whereIn('username', $studentNims->all());
        }

        $sessions = $query->get();
        if ($sessions->isEmpty()) {
            return collect();
        }

        $studentsByNim = Student::with(['user', 'supervisors.user'])
            ->whereIn('nim', $sessions->pluck('username')->unique()->all())
            ->get()
            ->keyBy('nim');

        $todayAttendances = DailyAttendance::whereDate('date', today())
            ->whereIn('student_id', $studentsByNim->pluck('id')->all())
            ->get()
            ->keyBy('student_id');

        $tz = config('app.timezone', 'Asia/Jakarta');

        return $sessions->map(function ($session) use ($studentsByNim, $todayAttendances, $tz) {
            $student = $studentsByNim->get($session->username);
            $startedAt = $session->acctstarttime ? Carbon::parse($session->acctstarttime)->setTimezone($tz) : now();
            $runningMinutes = max(0, (int) $startedAt->diffInMinutes(now()));
            $attendance = $student ? $todayAttendances->get($student->id) : null;

            return (object) [
                'radacctid' => $session->radacctid,
                'nim' => $session->username,
                'student' => $student,
                'framed_ip' => $session->framedipaddress,
                'mac_address' => $session->callingstationid,
                'started_at' => $startedAt,
                'running_minutes' => $runningMinutes,
                'today_total_minutes' => $attendance ? max($attendance->total_presence_minutes, $runningMinutes) : $runningMinutes,
                'daily_goal' => $attendance?->daily_goal,
                'focus_score' => $attendance?->focus_score ?? 100,
                'input_mb' => round(((int) $session->acctinputoctets) / 1048576, 1),
                'output_mb' => round(((int) $session->acctoutputoctets) / 1048576, 1),
            ];
        })->filter(fn ($row) => $row->student !== null)->values();
    }

    public function syncDailyAttendance(?Carbon $date = null): int
    {
        if (! Schema::hasTable('radacct')) {
            return 0;
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $targetDate = ($date ?? today())->copy()->startOfDay();
        $dayEnd = $targetDate->copy()->endOfDay();
        // PostgreSQL radacct stores timestamptz in UTC; query with UTC bounds so WIB day boundaries align.
        $isPgsql = DB::getDriverName() === 'pgsql';
        $queryStart = $isPgsql ? $targetDate->copy()->utc()->toDateTimeString() : $targetDate;
        $queryEnd = $isPgsql ? $dayEnd->copy()->utc()->toDateTimeString() : $dayEnd;
        $rule = LabRule::current();
        $isHoliday = Holiday::whereDate('date', $targetDate)->exists();
        $isRequiredDay = in_array($targetDate->dayOfWeekIso, $rule->active_days ?? [1, 2, 3, 4, 5], true);

        $students = Student::where('approval_status', 'approved')->where('academic_status', 'aktif')->get();
        $updatedCount = 0;

        foreach ($students as $student) {
            $sessions = DB::table('radacct')
                ->where('username', $student->nim)
                ->where('acctstarttime', '<=', $queryEnd)
                ->where(function ($q) use ($queryStart) {
                    $q->whereNull('acctstoptime')
                        ->orWhere('acctstoptime', '>=', $queryStart);
                })
                ->orderBy('acctstarttime')
                ->get();

            $totalSeconds = 0;
            $firstLogin = null;
            $lastActivity = null;
            $macs = $student->registered_macs ?? [];

            foreach ($sessions as $s) {
                $start = Carbon::parse($s->acctstarttime)->setTimezone($tz);
                if ($start->lt($targetDate)) {
                    $start = $targetDate->copy();
                }

                $end = $s->acctstoptime
                    ? Carbon::parse($s->acctstoptime)->setTimezone($tz)
                    : ($targetDate->isToday() ? now() : $dayEnd->copy());

                if ($end->gt($dayEnd)) {
                    $end = $dayEnd->copy();
                }

                if ($end->gt($start)) {
                    $totalSeconds += $start->diffInSeconds($end);
                }

                if ($firstLogin === null || $start->lt($firstLogin)) {
                    $firstLogin = $start;
                }
                if ($lastActivity === null || $end->gt($lastActivity)) {
                    $lastActivity = $end;
                }

                if (! empty($s->callingstationid) && ! in_array($s->callingstationid, $macs, true)) {
                    $macs[] = $s->callingstationid;
                }
            }

            if ($macs !== ($student->registered_macs ?? [])) {
                $student->update(['registered_macs' => array_slice(array_values(array_unique($macs)), 0, 5)]);
            }

            $presenceMinutes = (int) floor($totalSeconds / 60);
            $hasApprovedLeave = StudentLeave::where('student_id', $student->id)
                ->whereDate('date', $targetDate)
                ->where('status', 'approved')
                ->exists();

            $existing = DailyAttendance::where('student_id', $student->id)
                ->whereDate('date', $targetDate)
                ->first();

            if ($presenceMinutes === 0 && ! $hasApprovedLeave && ! $isHoliday && ! $isRequiredDay && ! $existing) {
                continue;
            }

            $status = match (true) {
                $isHoliday => 'libur',
                $hasApprovedLeave => 'izin',
                $presenceMinutes >= $rule->min_presence_minutes => 'hadir_penuh',
                $presenceMinutes > 0 => 'kurang_jam',
                default => 'tidak_hadir',
            };

            $payload = [
                'first_login_at' => $firstLogin ?? $existing?->first_login_at,
                'last_activity_at' => $lastActivity ?? $existing?->last_activity_at,
                'total_presence_minutes' => $presenceMinutes > 0 ? $presenceMinutes : ($existing?->total_presence_minutes ?? 0),
                'active_minutes' => $presenceMinutes > 0
                    ? max($existing?->active_minutes ?? 0, (int) round($presenceMinutes * 0.75))
                    : ($existing?->active_minutes ?? 0),
                'status' => $status,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                DailyAttendance::create(array_merge([
                    'student_id' => $student->id,
                    'date' => $targetDate->toDateString(),
                    'focus_score' => 100,
                ], $payload));
            }

            $updatedCount++;
        }

        return $updatedCount;
    }

    public function notifyAbsentStudents(): int
    {
        $rule = LabRule::current();
        $threshold = max(2, (int) $rule->absent_alert_days);
        $sent = 0;

        $students = Student::with(['user', 'supervisors.user'])
            ->where('approval_status', 'approved')
            ->get();

        foreach ($students as $student) {
            $recent = DailyAttendance::where('student_id', $student->id)
                ->whereIn('status', ['hadir_penuh', 'kurang_jam', 'tidak_hadir'])
                ->orderByDesc('date')
                ->limit($threshold)
                ->get();

            if ($recent->count() < $threshold) {
                continue;
            }

            $allAbsent = $recent->every(fn ($row) => $row->status === 'tidak_hadir');
            if (! $allAbsent) {
                continue;
            }

            foreach ($student->supervisors as $supervisor) {
                $alreadyNotifiedToday = AppNotification::where('user_id', $supervisor->user_id)
                    ->where('type', 'absent_alert')
                    ->whereDate('created_at', today())
                    ->where('payload->student_id', $student->id)
                    ->exists();

                if ($alreadyNotifiedToday) {
                    continue;
                }

                AppNotification::create([
                    'user_id' => $supervisor->user_id,
                    'type' => 'absent_alert',
                    'title' => "Peringatan Absen: {$student->user->name}",
                    'body' => "{$student->user->name} ({$student->nim}) tidak hadir di lab selama {$threshold} hari kerja berturut-turut.",
                    'payload' => ['student_id' => $student->id, 'nim' => $student->nim, 'days' => $threshold],
                ]);
                $sent++;
            }
        }

        return $sent;
    }

    private function upsertRadiusAttribute(string $table, string $username, string $attribute, string $op, string $value): void
    {
        $exists = DB::table($table)
            ->where('username', $username)
            ->where('attribute', $attribute)
            ->exists();

        if ($exists) {
            DB::table($table)
                ->where('username', $username)
                ->where('attribute', $attribute)
                ->update(['op' => $op, 'value' => $value]);
        } else {
            DB::table($table)->insert([
                'username' => $username,
                'attribute' => $attribute,
                'op' => $op,
                'value' => $value,
            ]);
        }
    }
}
