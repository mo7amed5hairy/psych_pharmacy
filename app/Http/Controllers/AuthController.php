<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DraftReconciler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->isMedicalSupplyUser()) {
                return redirect()->route('medical-supply.items.index');
            }
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'employee_code' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('employee_code', $request->employee_code)->first();

        if (!$user) {
            return back()->withErrors(['employee_code' => 'رقم الموظف غير مسجل بالنظام'])->withInput();
        }

        if ($user->isMedicalSupplyUser()) {
            return back()->withErrors(['employee_code' => 'هذا الحساب مخصص لإدارة التموين الطبي. استخدم صفحة الدخول الخاصة بالتموين الطبي.'])->withInput();
        }

        if (!Hash::check($request->password, $user->password_hash)) {
            return back()->withErrors(['password' => 'كلمة المرور غير صحيحة'])->withInput();
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Clean up drafts that were already saved into the real tables.
        (new DraftReconciler())->healUser($user);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        $isMedicalSupply = Auth::check() && Auth::user()->isMedicalSupplyUser();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($isMedicalSupply ? 'medical-supply.login' : 'login');
    }
}
