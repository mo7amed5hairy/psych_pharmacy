<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class PermissionController extends Controller
{
    /** Accounts allowed to manage user permissions. */
    private const ADMIN_CODES = ['1001', '7777', '1010'];

    /** Accounts that start with every module enabled unless explicitly switched off. */
    private const DEFAULT_ALL_CODES = ['7777', '1010'];

    /** @return array<string, string> module slug => Arabic label */
    public static function modules(): array
    {
        return [
            'drafts' => 'المسودات',
            'dashboard' => 'الرئيسية',
            'users' => 'إدارة المستخدمين',
            'medicines' => 'قاموس الأدوية',
            'units' => 'أنواع الوحدات',
            'stock' => 'رصيد المخزن(المخزن)',
            'stock_transfer' => 'نقل المخزون',
            'dispensed_medicines' => 'الأدوية المصروفة',
            'invoice_create' => 'إضافة فاتورة جديد',
            'invoice_list' => 'قائمة الفواتير',
            'report_monthly' => 'تقرير الأرصدة',
            'report_inventory' => 'الجرد',
        ];
    }

    /** @return array<string, string> medical supply module slug => Arabic label */
    public static function medicalSupplyModules(): array
    {
        return [
            'medical_supply_medicines' => 'أدوية التموين الطبي',
        ];
    }

    public function index()
    {
        if (!in_array(auth()->user()->employee_code, self::ADMIN_CODES)) {
            return redirect()->route('dashboard')->with('error', 'غير مصرح لك بدخول هذه الصفحة');
        }

        $modules = self::modules();
        $medicalModules = self::medicalSupplyModules();
        $isOwner = auth()->user()->employee_code === '1001';

        $users = User::where('employee_code', '!=', '1001')
            ->where(function ($q) {
                $q->where('is_medical_supply', false)->orWhereNull('is_medical_supply');
            })
            ->orderBy('name')
            ->get();

        $medicalSupplyUsers = $isOwner
            ? User::where('is_medical_supply', true)->orderBy('name')->get()
            : collect();

        return view('permissions.index', compact('users', 'modules', 'medicalModules', 'medicalSupplyUsers', 'isOwner'));
    }

    public function update(Request $request)
    {
        if (!in_array(auth()->user()->employee_code, self::ADMIN_CODES)) {
            abort(403);
        }

        $data = $request->input('perms', []);
        $modules = array_keys(self::modules());
        $medicalModules = array_keys(self::medicalSupplyModules());
        $isOwner = auth()->user()->employee_code === '1001';

        // Prevent accidental cross-writes.
        UserPermission::whereIn('module', $modules)
            ->whereHas('user', function ($q) {
                $q->where(function ($q2) {
                    $q2->where('is_medical_supply', false)->orWhereNull('is_medical_supply');
                });
            })
            ->delete();

        foreach ($data as $userId => $userModules) {
            $user = User::find($userId);
            if (!$user || $user->isMedicalSupplyUser()) {
                continue;
            }

            foreach ($userModules as $module => $value) {
                if (!in_array($module, $modules, true) || !$value) {
                    continue;
                }

                UserPermission::create([
                    'user_id' => $userId,
                    'module' => $module,
                    'is_granted' => true,
                ]);
            }
        }

        // 7777 and 1010 are granted every normal module by default. To let an admin
        // switch a module off for them, store an explicit "off" row instead of
        // simply omitting it.
        foreach (User::whereIn('employee_code', self::DEFAULT_ALL_CODES)->get() as $user) {
            $selected = array_keys($data[$user->id] ?? []);

            foreach ($modules as $module) {
                if (!in_array($module, $selected, true)) {
                    UserPermission::create([
                        'user_id' => $user->id,
                        'module' => $module,
                        'is_granted' => false,
                    ]);
                }
            }
        }

        // Medical supply permissions: only owner 1001, only medical-supply users.
        if ($isOwner) {
            UserPermission::whereIn('module', $medicalModules)->delete();
            $medicalData = $request->input('medical_perms', []);
            foreach ($medicalData as $userId => $userModules) {
                $user = User::find($userId);
                if (!$user || !$user->isMedicalSupplyUser()) {
                    continue;
                }
                foreach ($userModules as $module => $value) {
                    if (!in_array($module, $medicalModules, true) || !$value) {
                        continue;
                    }
                    UserPermission::create([
                        'user_id' => $userId,
                        'module' => $module,
                        'is_granted' => true,
                    ]);
                }
            }
        }

        return back()->with('success', 'تم تحديث الصلاحيات بنجاح');
    }

    // Failsafe to create the table if migrations failed
    public function initTable()
    {
        if (!auth()->check() || !in_array(auth()->user()->employee_code, self::ADMIN_CODES)) {
            return "Unauthorized";
        }

        if (!Schema::hasTable('user_permissions')) {
            Schema::create('user_permissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('module');
                $table->boolean('is_granted')->default(true);
                $table->timestamps();
                $table->unique(['user_id', 'module']);
            });
            return "Table created successfully!";
        }

        return "Table already exists.";
    }
}
