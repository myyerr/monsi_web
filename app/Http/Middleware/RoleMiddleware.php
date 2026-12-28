<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tidak terautentikasi.'], 401);
            }

            return redirect()->route('login');
        }

        // Enforce active account status on every request (web session & Sanctum token)
        if (! $user->is_active) {
            if ($request->expectsJson()) {
                $user->currentAccessToken()?->delete();

                return response()->json(['message' => 'Akun dinonaktifkan oleh admin lab.'], 403);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['identifier' => 'Akun dinonaktifkan oleh admin lab.']);
        }

        if (! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk peran ini.'], 403);
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
