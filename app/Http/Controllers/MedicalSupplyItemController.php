<?php

namespace App\Http\Controllers;

use App\Models\MedicalSupplyItem;
use Illuminate\Http\Request;

class MedicalSupplyItemController extends Controller
{
    public function index()
    {
        $items = MedicalSupplyItem::orderByDesc('updated_at')->orderByDesc('id')->get();
        $unitTypes = \App\Models\UnitType::orderBy('name')->get();
        return view('medical-supply.items.index', compact('items', 'unitTypes'));
    }

    public function print(Request $request)
    {
        $items = MedicalSupplyItem::query()
            ->orderByRaw("CASE WHEN stock_type IS NULL OR stock_type = '' THEN 1 ELSE 0 END")
            ->orderBy('stock_type')
            ->orderByRaw("CASE WHEN department IS NULL OR department = '' THEN 1 ELSE 0 END")
            ->orderBy('department')
            ->orderBy('id')
            ->get();

        $groups = $items->groupBy(function ($item) {
            $stock = trim((string) $item->stock_type) ?: '----';
            $dept = trim((string) $item->department);
            return $stock . '||' . $dept;
        });

        $autoPrint = $request->boolean('auto');

        return view('medical-supply.items.print', compact('items', 'groups', 'autoPrint'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateItem($request);
        $validated['final_price'] = MedicalSupplyItem::calculateFinalPrice(
            $validated['unit_price'],
            $validated['statement'],
            $validated['vat_percent']
        );
        // Manual add: month/year derived from created_at on display; store current month for clarity.
        $validated['supply_month'] = MedicalSupplyItem::formatSupplyMonthFromDate(now());

        MedicalSupplyItem::create($validated);

        return redirect()->route('medical-supply.items.index')->with('success', 'تم إضافة الصنف بنجاح');
    }

    public function update(Request $request, MedicalSupplyItem $medicalSupplyItem)
    {
        $validated = $this->validateItem($request);
        $validated['final_price'] = MedicalSupplyItem::calculateFinalPrice(
            $validated['unit_price'],
            $validated['statement'],
            $validated['vat_percent']
        );
        // Preserve original supply_month if it exists (imported), otherwise keep/create from created_at.
        if (empty($medicalSupplyItem->supply_month)) {
            $validated['supply_month'] = MedicalSupplyItem::formatSupplyMonthFromDate($medicalSupplyItem->created_at ?: now());
        } else {
            $validated['supply_month'] = $medicalSupplyItem->supply_month;
        }

        $medicalSupplyItem->update($validated);

        return redirect()->route('medical-supply.items.index')->with('success', 'تم تحديث الصنف بنجاح');
    }

    public function destroy(MedicalSupplyItem $medicalSupplyItem)
    {
        $medicalSupplyItem->delete();
        return redirect()->route('medical-supply.items.index')->with('success', 'تم حذف الصنف بنجاح');
    }

    private function validateItem(Request $request): array
    {
        $validated = $request->validate([
            'item_name' => 'required|string',
            'unit' => 'nullable|string|max:100',
            'statement' => 'required|in:محلي,مستورد',
            'vat_percent' => 'required|numeric',
            'unit_price' => 'required|numeric|min:0',
            'stock_type' => 'nullable|string|max:150',
            'bonus' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:150',
        ]);

        // Manual add form fixes VAT to 14%; imported rows may be 0 or 14.
        $vat = (float) $validated['vat_percent'];
        $validated['vat_percent'] = in_array($vat, [0.0, 14.0], true) ? $vat : 14.00;
        $validated['bonus'] = $request->filled('bonus') ? $validated['bonus'] : null;
        $validated['department'] = $request->filled('department') ? $validated['department'] : null;
        $validated['stock_type'] = $request->filled('stock_type') ? $validated['stock_type'] : null;
        $validated['unit'] = $request->filled('unit') ? $validated['unit'] : null;

        return $validated;
    }
}
