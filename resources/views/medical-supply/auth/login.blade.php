@extends('layouts.app')

@section('title', 'تسجيل دخول - إدارة التموين الطبي')

@section('content')
    <div class="relative flex items-center justify-center min-h-screen p-6 bg-cover bg-center bg-no-repeat" style="
            width: 100%;
            min-height: 100vh;
            background:
            linear-gradient(rgba(15, 118, 110, 0.55), rgba(236, 253, 245, 0.82)),
            url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=1600&q=80');
            background-size: cover;
            background-position: center;
        ">
        <div class="absolute inset-0 bg-teal-950/25 backdrop-blur-[2px]"></div>
        <div class="card w-full max-w-md p-8 relative z-10 bg-white/95 shadow-2xl rounded-2xl border border-white/40">
            <div class="flex flex-col items-center text-center mb-6">
                <div
                    class="w-16 h-16 rounded-2xl bg-gradient-to-br from-teal-600 to-emerald-500 flex items-center justify-center text-white text-3xl shadow-lg">
                    <i class="fas fa-truck-medical"></i>
                </div>
                <h1 class="text-2xl font-extrabold mt-4 text-slate-900">تسجيل دخول</h1>
                <p class="text-slate-600 text-sm mt-1 font-semibold">إدارة التموين الطبي</p>
            </div>

            <form method="POST" action="{{ route('medical-supply.login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label">كود الموظف</label>
                    <input type="text" name="employee_code" class="input @error('employee_code') border-rose-500 @enderror"
                        placeholder="مثال: 1024" value="{{ old('employee_code') }}" required autofocus>
                    @error('employee_code')
                        <p class="text-rose-600 text-xs mt-1 font-bold">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="label">كلمة المرور</label>
                    <input type="password" name="password" class="input @error('password') border-rose-500 @enderror"
                        placeholder="••••••••" required>
                    @error('password')
                        <p class="text-rose-600 text-xs mt-1 font-bold">{{ $message }}</p>
                    @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    تذكرني على هذا الجهاز
                </label>
                <button type="submit" class="btn w-full justify-center text-white" style="background:linear-gradient(135deg,#0f766e,#059669);">
                    <i class="fas fa-sign-in-alt"></i> دخول
                </button>
            </form>

            <div class="mt-6 p-3 bg-teal-50 border border-teal-100 rounded-xl text-xs text-teal-800 leading-6">
                <i class="fas fa-shield-alt ml-1"></i> هذه الصفحة مخصصة لمستخدمي إدارة التموين الطبي فقط.
            </div>
        </div>
    </div>
@endsection
