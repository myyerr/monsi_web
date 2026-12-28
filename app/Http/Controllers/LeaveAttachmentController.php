<?php

namespace App\Http\Controllers;

use App\Models\StudentLeave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LeaveAttachmentController extends Controller
{
    public function show(Request $request, StudentLeave $leave): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        $allowed = $user->isAdmin()
            || ($user->isMahasiswa() && $user->student && $user->student->id === $leave->student_id)
            || ($user->isDosen() && $user->supervisor && $user->supervisor->students()->where('students.id', $leave->student_id)->exists());

        abort_unless($allowed, 403, 'Akses ke berkas bukti ditolak.');
        abort_unless(! empty($leave->attachment_path), 404);

        if (Storage::disk('local')->exists($leave->attachment_path)) {
            return response()->file(Storage::disk('local')->path($leave->attachment_path), [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        // Backwards-compatible fallback for older uploads stored on public disk
        if (Storage::disk('public')->exists($leave->attachment_path)) {
            return response()->file(Storage::disk('public')->path($leave->attachment_path), [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        abort(404);
    }
}
