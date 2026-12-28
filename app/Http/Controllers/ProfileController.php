<?php

namespace App\Http\Controllers;

use App\Services\AchievementService;
use App\Services\RadiusSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, AchievementService $achievementService): View
    {
        $user = $request->user();
        $student = null;
        $tieredBadges = null;
        $totalPoints = 0;

        if ($user->isMahasiswa()) {
            $student = $user->student()->with(['supervisors.user', 'badges'])->firstOrFail();
            $tieredBadges = $achievementService->tieredProgress($student);
            $totalPoints = (int) $student->badges->sum('points');
        } elseif ($user->isDosen()) {
            $user->load('supervisor');
        }

        return view('profile.show', compact('user', 'student', 'tieredBadges', 'totalPoints'));
    }

    public function updatePassword(Request $request, RadiusSyncService $radiusService): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama tidak sesuai.']);
        }

        $user->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ]);

        // Revoke any Sanctum API tokens after password change
        $user->tokens()->delete();

        if ($user->isMahasiswa() && $user->student) {
            $radiusService->syncStudent($user->student, $data['password']);
        }

        return back()->with('status', 'Password berhasil diperbarui'.($user->isMahasiswa() ? ' dan disinkronkan ke Wi-Fi lab.' : '.'));
    }
}
