<?php

namespace App\Services;

use App\Mail\StudentRegistrationRejectedMail;
use App\Mail\StudentVerificationCodeMail;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RegistrationApprovalService
{
    public function approveAndSendCode(Student $student, User $actor): array
    {
        $student->loadMissing('user');
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $student->update([
            'approval_status' => 'awaiting_verification',
            'wifi_active' => false,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'verification_code_hash' => Hash::make($code),
            'verification_expires_at' => now()->addHours(24),
            'verification_attempts' => 0,
            'rejection_reason' => null,
        ]);

        $verifyUrl = route('verify.show', ['nim' => $student->nim]);
        $mailSent = true;
        try {
            Mail::to($student->user->email)->send(new StudentVerificationCodeMail(
                student: $student,
                code: $code,
                approverName: $actor->name,
                verifyUrl: $verifyUrl,
            ));
        } catch (Throwable $e) {
            $mailSent = false;
            Log::warning('Gagal mengirim email kode verifikasi mahasiswa', [
                'student_id' => $student->id,
                'email' => $student->user->email,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'mail_sent' => $mailSent,
            'message' => $mailSent
                ? "Pendaftaran {$student->user->name} disetujui. Kode verifikasi 6 digit telah dikirim ke {$student->user->email}."
                : "Pendaftaran {$student->user->name} disetujui, namun pengiriman email gagal (cek konfigurasi SMTP di .env server).",
        ];
    }

    public function rejectWithReason(Student $student, User $actor, string $reason, RadiusSyncService $radiusService): array
    {
        $student->loadMissing('user');
        $cleanReason = trim($reason);

        $student->update([
            'approval_status' => 'rejected',
            'wifi_active' => false,
            'pending_wifi_secret' => null,
            'verification_code_hash' => null,
            'verification_expires_at' => null,
            'verification_attempts' => 0,
            'rejection_reason' => $cleanReason,
        ]);

        $radiusService->syncStudent($student);

        $mailSent = true;
        try {
            Mail::to($student->user->email)->send(new StudentRegistrationRejectedMail(
                student: $student,
                reason: $cleanReason,
                reviewerName: $actor->name,
            ));
        } catch (Throwable $e) {
            $mailSent = false;
            Log::warning('Gagal mengirim email penolakan pendaftaran mahasiswa', [
                'student_id' => $student->id,
                'email' => $student->user->email,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'mail_sent' => $mailSent,
            'message' => $mailSent
                ? "Pendaftaran {$student->user->name} ditolak dan alasan telah dikirim ke {$student->user->email}."
                : "Pendaftaran {$student->user->name} ditolak (pengiriman email notifikasi gagal, cek SMTP).",
        ];
    }

    public function verifyCodeAndActivate(Student $student, string $code, RadiusSyncService $radiusService): array
    {
        $student->loadMissing('user');

        if ($student->approval_status !== 'awaiting_verification') {
            return ['ok' => false, 'error' => 'Akun ini tidak sedang menunggu kode verifikasi.'];
        }

        if (! $student->verification_code_hash || ! $student->verification_expires_at || $student->verification_expires_at->isPast()) {
            return ['ok' => false, 'error' => 'Kode verifikasi sudah kedaluwarsa. Minta dosen/admin mengirim ulang kode.'];
        }

        if ($student->verification_attempts >= 5) {
            return ['ok' => false, 'error' => 'Kode terkunci karena 5 kali salah. Minta dosen/admin mengirim ulang kode baru.'];
        }

        if (! Hash::check(trim($code), $student->verification_code_hash)) {
            $student->increment('verification_attempts');
            $remaining = max(0, 5 - $student->fresh()->verification_attempts);

            return ['ok' => false, 'error' => "Kode verifikasi tidak cocok. Sisa percobaan: {$remaining}."];
        }

        $plainWifiSecret = null;
        if (! empty($student->pending_wifi_secret)) {
            try {
                $plainWifiSecret = Crypt::decryptString($student->pending_wifi_secret);
            } catch (Throwable) {
                $plainWifiSecret = null;
            }
        }

        $student->update([
            'approval_status' => 'approved',
            'wifi_active' => true,
            'pending_wifi_secret' => null,
            'verification_code_hash' => null,
            'verification_expires_at' => null,
            'verification_attempts' => 0,
            'rejection_reason' => null,
        ]);

        $student->user->forceFill(['email_verified_at' => now()])->save();

        // Sync real student password to FreeRADIUS (never default to public NIM)
        $radiusService->syncStudent($student->fresh(), $plainWifiSecret);

        // Notify assigned supervisors via FCM so Android updates Bimbingan list immediately
        $student->loadMissing(['user', 'supervisors.user']);
        $fcm = app(FcmPushService::class);
        foreach ($student->supervisors as $sup) {
            $fcm->sendToUser(
                $sup->user,
                "Akun Aktif: {$student->user->name}",
                "{$student->user->name} ({$student->nim}) telah verifikasi email dan masuk daftar bimbingan.",
                ['type' => 'student_activated', 'student_id' => $student->id]
            );
        }

        return ['ok' => true, 'error' => null];
    }
}
