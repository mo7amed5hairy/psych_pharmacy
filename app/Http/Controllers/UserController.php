<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $query = User::orderBy('name');

        // Medical-supply users are visible only in admin 1001's user management.
        if (auth()->user()->employee_code !== '1001') {
            $query->where(function ($q) {
                $q->where('is_medical_supply', false)->orWhereNull('is_medical_supply');
            });
        }

        $users = $query->get();
        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'employee_code' => 'required|string|max:20|unique:users,employee_code',
            'password' => 'required|string|min:4|confirmed',
            'is_medical_supply' => 'nullable|boolean',
        ]);

        $isMedicalSupply = auth()->user()->employee_code === '1001'
            ? $request->boolean('is_medical_supply')
            : false;

        User::create([
            'name' => $validated['name'],
            'employee_code' => $validated['employee_code'],
            'is_medical_supply' => $isMedicalSupply,
            'password_hash' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('success', 'تم إضافة المستخدم بنجاح');
    }

    public function edit(User $user)
    {
        if (auth()->user()->employee_code !== '1001' && $user->isMedicalSupplyUser()) {
            abort(403);
        }

        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        if (auth()->user()->employee_code !== '1001' && $user->isMedicalSupplyUser()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'employee_code' => 'required|string|max:20|unique:users,employee_code,' . $user->id,
            'password' => 'nullable|string|min:4|confirmed',
            'is_medical_supply' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $validated['name'],
            'employee_code' => $validated['employee_code'],
        ];

        if (auth()->user()->employee_code === '1001') {
            $data['is_medical_supply'] = $request->boolean('is_medical_supply');
        }

        if ($request->filled('password')) {
            $data['password_hash'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'تم تحديث بيانات المستخدم بنجاح');
    }

    public function destroy(User $user)
    {
        if (auth()->user()->employee_code !== '1001' && $user->isMedicalSupplyUser()) {
            abort(403);
        }

        $user->delete();
        return redirect()->route('users.index')->with('success', 'تم حذف المستخدم بنجاح');
    }
}
