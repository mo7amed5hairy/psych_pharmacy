<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BlockMedicalSupplyUsers
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && Auth::user()->isMedicalSupplyUser()) {
            // Background / AJAX requests must not destroy a valid medical-supply
            // session. Reject them only.
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'هذا الحساب مخصص لإدارة التموين الطبي.',
                ], 403);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('medical-supply.login')->withErrors([
                'employee_code' => 'هذا الحساب مخصص لإدارة التموين الطبي. استخدم صفحة الدخول الخاصة بالتموين الطبي.',
            ]);
        }

        return $next($request);
    }
}
