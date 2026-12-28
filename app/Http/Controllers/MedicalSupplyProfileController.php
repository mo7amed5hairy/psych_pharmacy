<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MedicalSupplyProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('medical-supply.profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'employee_code' => 'required|string|max:20|unique:users,employee_code,' . $user->id,
            'password' => 'nullable|string|min:4|confirmed',
        ]);

        $data = [
            'name' => $validated['name'],
            'employee_code' => $validated['employee_code'],
        ];

        if ($request->filled('password')) {
            $data['password_hash'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('medical-supply.profile.edit')->with('success', 'تم تحديث بيانات الحساب بنجاح');
    }
}
