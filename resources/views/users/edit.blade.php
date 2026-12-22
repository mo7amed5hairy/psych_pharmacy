@extends('layouts.app')

@section('title', 'تعديل بيانات مستخدم - النظام')
@section('page-title', 'تعديل بيانات مستخدم')
@section('page-subtitle', 'تعديل بيانات الصيدلي: ' . $user->name)

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="card p-8">
            <form action="{{ route('users.update', $user) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="label">اسم الموظف</label>
                    <input type="text" name="name" class="input" placeholder="ادخل الاسم بالكامل"
                        value="{{ old('name', $user->name) }}" required autofocus>
                    @error('name') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label">كود الموظف</label>
                    <input type="text" name="employee_code" class="input" placeholder="مثال: 1024"
                        value="{{ old('employee_code', $user->employee_code) }}" required>
                    @error('employee_code') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                @if(auth()->user()->employee_code === '1001')
                    <div class="p-4 bg-teal-50 border border-teal-200 rounded-xl">
                        <label class="flex items-center justify-between gap-4 cursor-pointer">
                            <div>
                                <div class="font-bold text-slate-800">مستخدم ادارة تموين طبي</div>
                                <div class="text-xs text-slate-500 mt-1">تفعيل هذا الخيار يجعل الحساب يدخل من صفحة دخول التموين الطبي فقط ويشاهد صفحات التموين الطبي فقط.</div>
                            </div>
                            <input type="hidden" name="is_medical_supply" value="0">
                            <label class="switch">
                                <input type="checkbox" name="is_medical_supply" value="1" {{ old('is_medical_supply', $user->is_medical_supply) ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </label>
                    </div>
                @endif

                <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl mb-4">
                    <p class="text-xs text-amber-800 leading-5">
                        <i class="fas fa-info-circle ml-1"></i> اترك حقل كلمة المرور فارغاً إذا لم ترد تغييرها.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="label">كلمة المرور الجديدة</label>
                        <input type="password" name="password" class="input" placeholder="••••••••">
                        @error('password') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">تأكيد كلمة المرور</label>
                        <input type="password" name="password_confirmation" class="input" placeholder="••••••••">
                    </div>
                </div>

                <div class="flex gap-3 pt-4 justify-end">
                    <a href="{{ route('users.index') }}" class="btn btn-ghost">إلغاء</a>
                    <button type="submit" class="btn btn-success px-8">
                        <i class="fas fa-save"></i> حفظ التعديلات
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .switch { position: relative; display: inline-block; width: 44px; height: 22px; flex-shrink:0; }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .4s; border-radius: 34px; }
    .slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
    input:checked + .slider { background-color: #14b8a6; }
    input:checked + .slider:before { transform: translateX(22px); }
</style>
@endpush
