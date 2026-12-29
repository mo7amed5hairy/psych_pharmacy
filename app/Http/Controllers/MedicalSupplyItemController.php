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
        $stores = \App\Models\MedicalSupplyStore::orderBy('name')->pluck('name')->values();
        return view('medical-supply.items.index', compact('items', 'unitTypes', 'stores'));
    }

    public function print(Request $request)
    {
        $items = MedicalSupplyItem::query()
            ->get()
            ->sortBy(function ($item) {
                $stock = $item->derived_stock_type ?: '----';
                $dept = trim((string) $item->department);
                return $dept . '||' . $stock . '||' . str_pad((string) $item->id, 10, '0', STR_PAD_LEFT);
            })
            ->values();

        $groups = $items->groupBy(function ($item) {
            $stock = $item->derived_stock_type ?: '----';
            $dept = trim((string) $item->department);
            return $dept . '||' . $stock;
        });

        $autoPrint = $request->boolean('auto');

        return view('medical-supply.items.print', compact('items', 'groups', 'autoPrint'));
    }

    /**
     * Converts the print HTML sent by the page (current filtered rows) into a
     * real-text PDF file using headless Chrome/Edge, and returns it for download.
     */
    public function exportPdf(Request $request)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        @ignore_user_abort(true);
        $data = $request->json()->all();

        $html = (string) ($data['html'] ?? '');
        if ($html === '' || strlen($html) > 12 * 1024 * 1024) {
            return response()->json(['error' => 'طلب غير صالح.'], 422);
        }
        // Make sure no stray output (e.g. a BOM from an included file) is prepended to the PDF bytes.
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $filename = (string) ($data['filename'] ?? 'medical-supply.pdf');
        if (!preg_match('/^[A-Za-z0-9_-]{1,60}\.pdf$/', $filename)) {
            $filename = 'medical-supply.pdf';
        }

        $browser = $this->findPdfBrowser();
        if (!$browser) {
            return response()->json(['error' => 'لا يوجد متصفح Chrome أو Edge على السيرفر لإنشاء ملف PDF.'], 500);
        }

        $base = storage_path('app/pdf-export/' . uniqid('ms_', true));
        @mkdir($base, 0777, true);
        $htmlFile = $base . DIRECTORY_SEPARATOR . 'page.html';
        $pdfFile = $base . DIRECTORY_SEPARATOR . 'page.pdf';
        $profileDir = $base . DIRECTORY_SEPARATOR . 'profile';
        file_put_contents($htmlFile, $html);

        $cmd = '"' . $browser . '" --headless=new --disable-gpu --no-sandbox --no-first-run --no-default-browser-check'
            . ' --disable-extensions --disable-crash-reporter --no-pdf-header-footer'
            . ' --user-data-dir=' . escapeshellarg($profileDir)
            . ' --print-to-pdf=' . escapeshellarg($pdfFile)
            . ' ' . escapeshellarg($htmlFile) . ' 2>&1';
        $output = [];
        $exitCode = 1;
        exec($cmd, $output, $exitCode);

        if (!is_file($pdfFile) || filesize($pdfFile) < 100) {
            \Illuminate\Support\Facades\File::deleteDirectory($base);
            return response()->json([
                'error' => 'تعذر إنشاء ملف PDF.',
                'details' => mb_substr(implode("\n", $output), 0, 500),
            ], 500);
        }

        // Add an invisible searchable text layer (base codepoints) on top of the
        // Chrome-rendered PDF so every word is searchable in any viewer.
        $finalPdf = $base . DIRECTORY_SEPARATOR . 'final.pdf';
        $script = base_path('storage/app/pdf-export/add_search_layer.py');
        $python = 'C:\\Python314\\python.exe';
        $cmd2 = escapeshellarg($python) . ' ' . escapeshellarg($script)
            . ' ' . escapeshellarg($pdfFile)
            . ' ' . escapeshellarg($htmlFile)
            . ' ' . escapeshellarg($finalPdf) . ' 2>&1';
        $out2 = [];
        $exit2 = 0;
        exec($cmd2, $out2, $exit2);

        $target = is_file($finalPdf) && filesize($finalPdf) > 100 ? $finalPdf : $pdfFile;
        $pdfContent = file_get_contents($target);
        \Illuminate\Support\Facades\File::deleteDirectory($base);
        $pdfContent = preg_replace('/^\xEF\xBB\xBF/', '', (string) $pdfContent);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($pdfContent),
            'Cache-Control' => 'no-store',
        ]);
    }

    private function findPdfBrowser(): ?string
    {
        $candidates = array_filter([
            env('PDF_BROWSER_PATH'),
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
        ]);
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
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

    public function storeStore(Request $request)
    {
        // Drop any stray buffered output (e.g. a BOM) so the JSON body is clean for fetch().json().
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        $validated = $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $name = trim($validated['name']);
        if ($name === '') {
            return response()->json(['message' => 'اسم المخزن مطلوب.'], 422);
        }

        $store = \App\Models\MedicalSupplyStore::firstOrCreate(['name' => $name]);

        return response()->json(['id' => $store->id, 'name' => $store->name], $store->wasRecentlyCreated ? 201 : 200);
    }

    public function storeUnit(Request $request)
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $name = trim($validated['name']);
        if ($name === '') {
            return response()->json(['message' => 'اسم الوحدة مطلوب.'], 422);
        }

        $unit = \App\Models\UnitType::firstOrCreate(['name' => $name]);

        return response()->json(['id' => $unit->id, 'name' => $unit->name], $unit->wasRecentlyCreated ? 201 : 200);
    }

    private function validateItem(Request $request): array
    {
        $validated = $request->validate([
            'item_name' => 'required|string',
            'unit' => 'required|string|max:100',
            'statement' => 'required|in:محلي,مستورد',
            'vat_percent' => 'nullable|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'bonus' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:150',
        ]);

        // VAT is optional: empty => 0%. Any positive number is accepted as percent.
        $vat = $request->filled('vat_percent') ? (float) $validated['vat_percent'] : 0.0;
        $validated['vat_percent'] = $vat;
        $validated['bonus'] = $request->filled('bonus') ? $validated['bonus'] : null;
        $validated['department'] = $request->filled('department') ? $validated['department'] : null;
        $validated['stock_type'] = null;

        return $validated;
    }
}
