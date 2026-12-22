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

    public static function calculateFinalPrice($unitPrice, ?string $statement, $vatPercent = 14): float
    {
        $unit = (float) $unitPrice;
        $commission = self::commissionPercent($statement);
        $vat = (float) $vatPercent;
        $total = $unit + ($unit * $commission / 100) + ($unit * $vat / 100);
        return round($total, 4);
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
