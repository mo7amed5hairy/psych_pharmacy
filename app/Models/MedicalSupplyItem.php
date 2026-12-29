<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class MedicalSupplyItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_name',
        'unit',
        'statement',
        'vat_percent',
        'unit_price',
        'final_price',
        'stock_type',
        'bonus',
        'department',
        'supply_month',
    ];

    protected $casts = [
        'vat_percent' => 'decimal:2',
        'unit_price' => 'decimal:4',
        'final_price' => 'decimal:4',
    ];

    public static function statementOptions(): array
    {
        return [
            'محلي' => 5.0,
            'مستورد' => 7.0,
            'شام-بونص' => 0.0,
        ];
    }

    public static function commissionPercent(?string $statement): float
    {
        return self::statementOptions()[$statement] ?? 0.0;
    }

    public static function calculateFinalPrice($unitPrice, ?string $statement, $vatPercent = 0): float
    {
        $unit = (float) $unitPrice;
        $commission = self::commissionPercent($statement);
        $vat = (float) $vatPercent;
        $total = $unit + ($unit * $commission / 100) + ($unit * $vat / 100);
        return round($total, 4);
    }

    /**
     * Stock type is derived from the unit type as the singular unit name
     * (e.g. قرص => قرص, أمبول => أمبول, فيال => فيال).
     */
    public static function stockTypeFromUnit(?string $unit): string
    {
        $raw = trim((string) $unit);
        if ($raw === '') {
            return '----';
        }

        // Normalized unit => singular display name (old plural values are folded into the singular).
        $map = [
            'قرص' => 'قرص',
            'اقراص' => 'قرص',
            'اقراص مهبليه' => 'قرص مهبلي',
            'كبسوله' => 'كبسولة',
            'كبسولات' => 'كبسولة',
            'امبول' => 'أمبول',
            'امبولات' => 'أمبول',
            'كيس' => 'كيس',
            'اكياس' => 'كيس',
            'زجاجه' => 'زجاجة',
            'زجاجات' => 'زجاجة',
            'تيوب' => 'تيوب',
            'قطره' => 'قطرة',
            'قطرات' => 'قطرة',
            'انبوبه' => 'أنبوبة',
            'انابيب' => 'أنبوبة',
            'خرطوش' => 'خرطوش',
            'خرطوشه' => 'خرطوش',
            'خراطيش' => 'خرطوش',
            'سرنجه' => 'سرنجة',
            'سرنجات' => 'سرنجة',
            'فيال' => 'فيال',
            'فيالات' => 'فيال',
            'قلم' => 'قلم',
            'اقلام' => 'قلم',
            'علبه' => 'علبة',
            'علب' => 'علبة',
            'باتش' => 'باتش',
            'سبراي' => 'سبراي',
            'بخاخه' => 'بخاخة',
            'بخاخات' => 'بخاخة',
            'محلول' => 'محلول',
            'محاليل' => 'محلول',
            'كريم' => 'كريم',
            'كريمات' => 'كريم',
            'لبوس' => 'لبوس',
            'جل' => 'جل',
            'برطمان' => 'برطمان',
            'بودر' => 'بودر',
            'فيلم' => 'فيلم',
            'افلام' => 'فيلم',
            'ورقه' => 'ورقة',
            'مضمضه' => 'مضمضة',
            'شراب' => 'شراب',
            'قطعه' => 'قطعة',
            'قطع' => 'قطعة',
            'متر' => 'متر',
            'رباط' => 'رباط',
            'اربطة' => 'رباط',
            'بكره' => 'بكرة',
            'جركن' => 'جركن',
        ];

        return $map[self::normalizeUnitName($raw)] ?? $raw;
    }

    private static function normalizeUnitName(string $value): string
    {
        $value = str_replace(['أ', 'إ', 'آ'], 'ا', $value);
        $value = str_replace(['ة', 'ى'], ['ه', 'ي'], $value);
        $value = preg_replace('/\s+/u', ' ', trim($value));

        return mb_strtolower($value, 'UTF-8');
    }

    public function getDerivedStockTypeAttribute(): string
    {
        return self::stockTypeFromUnit($this->unit);
    }

    public static function formatSupplyMonthFromDate($date): string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        return $carbon->locale('en')->format('M Y'); // e.g. Dec 2026
    }

    public function getDisplaySupplyMonthAttribute(): string
    {
        $raw = trim((string) $this->supply_month);
        if ($raw !== '') {
            // Normalize Nov2026 => Nov 2026
            if (preg_match('/^([A-Za-z]{3,})\s*(\d{4})$/', $raw, $m)) {
                return ucfirst(strtolower($m[1])) . ' ' . $m[2];
            }
            return $raw;
        }
        if ($this->created_at) {
            return self::formatSupplyMonthFromDate($this->created_at);
        }
        return '';
    }
}
