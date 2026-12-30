<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaptivePortalController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\LeaveAttachmentController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('landing'))->name('landing');
Route::get('/download', fn () => view('download'))->name('download.apk');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::get('/verify-email', [AuthController::class, 'showVerify'])->name('verify.show');
Route::post('/verify-email', [AuthController::class, 'verifyEmail'])->name('verify.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Captive Portal (diarahkan dari MikroTik Hotspot)
Route::get('/portal', [CaptivePortalController::class, 'show'])->name('portal.show');
Route::post('/portal/login', [CaptivePortalController::class, 'authenticate'])->name('portal.auth');

// Profil & Ganti Password (semua role)
Route::middleware('auth')->group(function () {
    Route::get('/leaves/{leave}/attachment', [LeaveAttachmentController::class, 'show'])->name('leaves.attachment');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/notifications/poll', function () {
        $user = auth()->user();
        if ($user->isAdmin()) {
            $pendingStudents = \App\Models\Student::where('approval_status', 'pending')->count();
            return response()->json([
                'pending_count' => $pendingStudents,
                'summary' => $pendingStudents > 0 ? "{$pendingStudents} pendaftaran mahasiswa baru menunggu persetujuan." : '',
                'target_url' => route('admin.students', ['status' => 'pending']),
            ]);
        }
        if ($user->isDosen() && $user->supervisor) {
            $supIds = $user->supervisor->students()->pluck('students.id');
            $pendingStudents = $user->supervisor->students()->where('approval_status', 'pending')->count();
            $pendingLeaves = \App\Models\StudentLeave::whereIn('student_id', $supIds)->where('status', 'pending')->count();
            $total = $pendingStudents + $pendingLeaves;
            return response()->json([
                'pending_count' => $total,
                'summary' => $total > 0 ? "{$pendingStudents} akun mahasiswa & {$pendingLeaves} pengajuan izin menunggu." : '',
                'target_url' => route('dosen.approvals'),
            ]);
        }
        return response()->json(['pending_count' => 0, 'summary' => '', 'target_url' => '']);
    })->name('notifications.poll');
});

// Laporan Cetak / PDF & Ekspor CSV (Admin & Dosen)
Route::middleware(['auth', 'role:admin,dosen'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/csv', [ReportController::class, 'csv'])->name('csv');
});

// Admin Lab Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/sync', [AdminController::class, 'triggerSync'])->name('sync');
    Route::get('/students', [AdminController::class, 'students'])->name('students');
    Route::post('/students', [AdminController::class, 'storeStudent'])->name('students.store');
    Route::get('/students/{student}', [AdminController::class, 'studentDetail'])->name('students.show');
    Route::post('/students/{student}/progress', [AdminController::class, 'updateStudentProgress'])->name('students.progress');
    Route::put('/students/{student}', [AdminController::class, 'updateStudent'])->name('students.update');
    Route::delete('/students/{student}', [AdminController::class, 'destroyStudent'])->name('students.destroy');
    Route::post('/students/{student}/approve', [AdminController::class, 'approveStudent'])->name('students.approve');
    Route::post('/students/{student}/toggle-wifi', [AdminController::class, 'toggleWifi'])->name('students.toggle-wifi');
    Route::post('/students/{student}/academic-status', [AdminController::class, 'updateAcademicStatus'])->name('students.academic-status');
    Route::post('/students/{student}/reset-macs', [AdminController::class, 'resetMacs'])->name('students.reset-macs');
    Route::get('/supervisors', [AdminController::class, 'supervisors'])->name('supervisors');
    Route::post('/supervisors', [AdminController::class, 'storeSupervisor'])->name('supervisors.store');
    Route::put('/supervisors/{supervisor}', [AdminController::class, 'updateSupervisor'])->name('supervisors.update');
    Route::delete('/supervisors/{supervisor}', [AdminController::class, 'destroySupervisor'])->name('supervisors.destroy');
    Route::post('/supervisors/{supervisor}/toggle', [AdminController::class, 'toggleSupervisor'])->name('supervisors.toggle');
    Route::post('/supervisors/{supervisor}/reset-password', [AdminController::class, 'resetSupervisorPassword'])->name('supervisors.reset-password');
    Route::get('/rules', [AdminController::class, 'rules'])->name('rules');
    Route::put('/rules', [AdminController::class, 'updateRules'])->name('rules.update');
    Route::get('/domains', [AdminController::class, 'domains'])->name('domains');
    Route::post('/domains', [AdminController::class, 'storeDomain'])->name('domains.store');
    Route::delete('/domains/{domain}', [AdminController::class, 'deleteDomain'])->name('domains.delete');
});

// Dosen Pembimbing Routes
Route::middleware(['auth', 'role:dosen'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/', [DosenController::class, 'dashboard'])->name('dashboard');
    Route::get('/approvals', [DosenController::class, 'approvals'])->name('approvals');
    Route::get('/students/{student}', [DosenController::class, 'studentDetail'])->name('students.show');
    Route::post('/students/{student}/progress', [DosenController::class, 'updateProgress'])->name('students.progress');
    Route::post('/students/{student}/academic-status', [DosenController::class, 'updateAcademicStatus'])->name('students.academic-status');
    Route::post('/attendances/{attendance}/note', [DosenController::class, 'storeNote'])->name('attendances.note');
    Route::post('/leaves/{leave}/decide', [DosenController::class, 'decideLeave'])->name('leaves.decide');
    Route::post('/students/{student}/approve', [DosenController::class, 'approveStudent'])->name('students.approve');
});

// Mahasiswa Routes
Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/', [MahasiswaController::class, 'dashboard'])->name('dashboard');
    Route::get('/progres', [MahasiswaController::class, 'progressPage'])->name('progress');
    Route::get('/kehadiran', [MahasiswaController::class, 'attendancePage'])->name('attendance');
    Route::post('/logbook', [MahasiswaController::class, 'saveLogbook'])->name('logbook.save');
    Route::post('/stage', [MahasiswaController::class, 'updateStage'])->name('stage.update');
    Route::post('/progress', [MahasiswaController::class, 'updateProgress'])->name('progress.update');
    Route::post('/leaves', [MahasiswaController::class, 'storeLeave'])->name('leaves.store');
    Route::post('/milestones/{milestone}/cheer', [MahasiswaController::class, 'cheerMilestone'])->name('milestones.cheer');
    Route::post('/notifications/read', [MahasiswaController::class, 'markNotificationsRead'])->name('notifications.read');
});
