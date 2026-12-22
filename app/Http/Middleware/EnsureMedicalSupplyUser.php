<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureMedicalSupplyUser
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('medical-supply.login');
        }

        if (!Auth::user()->isMedicalSupplyUser()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'غير مصرح بالدخول إلى هذه الصفحة.'], 403);
            }
            return redirect()->route('unauthorized');
        }

        return $next($request);
    }
}
