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
