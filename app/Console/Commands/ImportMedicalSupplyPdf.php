<?php

namespace App\Console\Commands;

use App\Models\MedicalSupplyItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportMedicalSupplyPdf extends Command
{
    protected $signature = 'medical-supply:import-pdf {--file=novv26.pdf : PDF path relative to base path or absolute} {--fresh : Truncate medical_supply_items before import}';
    protected $description = 'Import medical supply items from the PDF into medical_supply_items table';

    public function handle(): int
    {
        $file = (string) $this->option('file');
        $path = $this->resolvePath($file);
        if (!is_file($path)) {
            $this->error("PDF not found: {$path}");
            return self::FAILURE;
        }

        $parser = base_path('scripts/parse_medical_supply_pdf.py');
        if (!is_file($parser)) {
            $this->error("Parser script not found: {$parser}");
            return self::FAILURE;
        }

        $jsonPath = storage_path('app/medical_supply_import.json');
        @mkdir(dirname($jsonPath), 0777, true);

        $cmd = 'py ' . escapeshellarg($parser) . ' ' . escapeshellarg($path) . ' ' . escapeshellarg($jsonPath);
        $output = [];
        $code = 0;
        exec($cmd . ' 2>&1', $output, $code);
        if ($code !== 0 || !is_file($jsonPath)) {
            $this->error('Parser failed: ' . implode("\n", $output));
            return self::FAILURE;
        }

        $payload = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($payload) || !isset($payload['items']) || !is_array($payload['items'])) {
            $this->error('Invalid parser output.');
            return self::FAILURE;
        }

        $items = $payload['items'];
        if ((bool) $this->option('fresh')) {
            DB::table('medical_supply_items')->truncate();
            $this->info('Truncated medical_supply_items.');
        }

        $inserted = 0;
        DB::beginTransaction();
        try {
            foreach ($items as $it) {
                if (empty($it['item_name'])) continue;
                MedicalSupplyItem::create([
                    'item_name' => (string) $it['item_name'],
                    'unit' => $it['unit'] ?? null,
                    'statement' => $it['statement'] ?? null,
                    'vat_percent' => isset($it['vat_percent']) ? (float) $it['vat_percent'] : 14.00,
                    'unit_price' => isset($it['unit_price']) ? (float) $it['unit_price'] : 0,
                    'final_price' => isset($it['final_price']) ? (float) $it['final_price'] : 0,
                    'stock_type' => $it['stock_type'] ?? null,
                    'bonus' => $it['bonus'] ?? null,
                    'department' => $it['department'] ?? null,
                    'supply_month' => $it['supply_month'] ?? null,
                ]);
                $inserted++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Import failed: ' . $e->getMessage());
            return self::FAILURE;
        }

        @unlink($jsonPath);
        $this->info("Imported {$inserted} medical supply items.");
        return self::SUCCESS;
    }

    private function resolvePath(string $file): string
    {
        if ($file === '') return base_path('novv26.pdf');
        if (preg_match('/^[A-Za-z]:\\\\|^\//', $file)) return $file;
        return base_path($file);
    }
}
