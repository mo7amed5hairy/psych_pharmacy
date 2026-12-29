<?php

namespace App\Services;

use App\Models\DispensedMedicine;
use App\Models\Draft;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\Stock;
use App\Models\UnitType;
use App\Models\User;
use App\Support\DraftClosure;

/**
 * Removes pending drafts whose underlying data was already written to the
 * real database tables (e.g. the user pressed "save" but the draft row
 * lingered). Keeps drafts that are still unsaved so the user can recover them.
 */
class DraftReconciler
{
    /**
     * Heal every pending draft owned by $user. Returns the list of healed UUIDs.
     *
     * @return array<int, string>
     */
    public function healUser(User $user): array
    {
        $healed = [];

        $drafts = Draft::where('user_id', $user->id)
            ->pending()
            ->get();

        foreach ($drafts as $draft) {
            if ($this->isAlreadySaved($draft)) {
                DraftClosure::close((int) $draft->user_id, (string) $draft->uuid);
                $draft->delete();
                $healed[] = (string) $draft->uuid;
            }
        }

        return $healed;
    }

    /**
     * Heal pending drafts for every user. Returns the list of healed UUIDs.
     *
     * @return array<int, string>
     */
    public function healAll(): array
    {
        $healed = [];

        foreach (Draft::pending()->get() as $draft) {
            if ($this->isAlreadySaved($draft)) {
                DraftClosure::close((int) $draft->user_id, (string) $draft->uuid);
                $draft->delete();
                $healed[] = (string) $draft->uuid;
            }
        }

        return $healed;
    }

    /**
     * Decide whether a pending draft's data already exists in its real table.
     */
    private function isAlreadySaved(Draft $draft): bool
    {
        $payload = is_array($draft->payload) ? $draft->payload : [];
        $userId = (int) $draft->user_id;

        return match ($draft->type) {
            'invoice' => $this->invoiceSaved($draft),
            'dispensed_medicine' => $this->dispensedSaved($userId, $payload),
            'medicine' => $this->medicineSaved($payload),
            'medicine_edit' => $this->medicineEditSaved($payload),
            'stock' => $this->stockSaved($userId, $payload),
            'stock_edit' => $this->stockEditSaved($userId, $payload),
            'stock_transfer' => $this->stockTransferSaved($userId, $payload),
            'unit' => $this->unitSaved($payload),
            'unit_edit' => $this->unitEditSaved($payload),
            default => false,
        };
    }

    private function invoiceSaved(Draft $draft): bool
    {
        return Invoice::where('user_id', $draft->user_id)
            ->where('client_uuid', $draft->uuid)
            ->exists();
    }

    private function dispensedSaved(int $userId, array $payload): bool
    {
        $items = $payload['medicines'] ?? null;

        if (!is_array($items) || $items === []) {
            return false;
        }

        foreach ($items as $item) {
            if (!is_array($item)) {
                return false;
            }

            $medicineId = (int) ($item['medicine_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);
            $date = $item['dispense_date'] ?? null;

            if ($medicineId <= 0 || $date === null || $date === '') {
                return false;
            }

            $query = DispensedMedicine::where('user_id', $userId)
                ->where('medicine_id', $medicineId)
                ->where('quantity', $quantity)
                ->whereDate('dispense_date', $date);

            $referral = $item['referral_number'] ?? null;
            if (is_string($referral) && $referral !== '') {
                $query->where('referral_number', $referral);
            } elseif ($referral === null) {
                $query->whereNull('referral_number');
            }

            if (!$query->exists()) {
                return false;
            }
        }

        return true;
    }

    private function medicineSaved(array $payload): bool
    {
        if (isset($payload['medicines']) && is_array($payload['medicines'])) {
            foreach ($payload['medicines'] as $row) {
                if (!is_array($row)) {
                    return false;
                }

                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    return false;
                }

                $query = Medicine::where('name', $name);
                if (isset($row['unit_type_id'])) {
                    $query->where('unit_type_id', (int) $row['unit_type_id']);
                }
                if (isset($row['price_hotline'])) {
                    $query->where('price_hotline', $row['price_hotline']);
                }
                if (isset($row['price_contract'])) {
                    $query->where('price_contract', $row['price_contract']);
                }
                if (isset($row['price_clinic'])) {
                    $query->where('price_clinic', $row['price_clinic']);
                }

                if (!$query->exists()) {
                    return false;
                }
            }

            return true;
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        $query = Medicine::where('name', $name);
        if (isset($payload['unit_type_id'])) {
            $query->where('unit_type_id', (int) $payload['unit_type_id']);
        }
        if (isset($payload['price_hotline'])) {
            $query->where('price_hotline', $payload['price_hotline']);
        }
        if (isset($payload['price_contract'])) {
            $query->where('price_contract', $payload['price_contract']);
        }
        if (isset($payload['price_clinic'])) {
            $query->where('price_clinic', $payload['price_clinic']);
        }

        return $query->exists();
    }

    private function medicineEditSaved(array $payload): bool
    {
        $id = (int) ($payload['medicine_id'] ?? 0);
        if ($id <= 0) {
            return false;
        }

        $medicine = Medicine::find($id);
        if (!$medicine) {
            return false;
        }

        if (isset($payload['name']) && $medicine->name !== $payload['name']) {
            return false;
        }
        if (isset($payload['unit_type_id']) && (int) $medicine->unit_type_id !== (int) $payload['unit_type_id']) {
            return false;
        }
        if (isset($payload['price_hotline']) && (float) $medicine->price_hotline !== (float) $payload['price_hotline']) {
            return false;
        }
        if (isset($payload['price_contract']) && (float) $medicine->price_contract !== (float) $payload['price_contract']) {
            return false;
        }
        if (isset($payload['price_clinic']) && (float) $medicine->price_clinic !== (float) $payload['price_clinic']) {
            return false;
        }

        return true;
    }

    private function stockSaved(int $userId, array $payload): bool
    {
        $medicineId = (int) ($payload['medicine_id'] ?? 0);
        $date = $payload['stock_date'] ?? null;

        if ($medicineId <= 0 || $date === null || $date === '') {
            return false;
        }

        $query = Stock::where('user_id', $userId)
            ->where('medicine_id', $medicineId)
            ->whereDate('stock_date', $date);

        if (isset($payload['quantity'])) {
            $query->where('quantity', (int) $payload['quantity']);
        }

        return $query->exists();
    }

    private function stockEditSaved(int $userId, array $payload): bool
    {
        $id = (int) ($payload['stock_id'] ?? 0);
        if ($id <= 0) {
            return false;
        }

        $stock = Stock::find($id);
        if (!$stock || (int) $stock->user_id !== $userId) {
            return false;
        }

        if (isset($payload['quantity']) && (int) $stock->quantity !== (int) $payload['quantity']) {
            return false;
        }
        if (isset($payload['dispensed']) && (int) $stock->dispensed !== (int) $payload['dispensed']) {
            return false;
        }

        return true;
    }

    private function stockTransferSaved(int $userId, array $payload): bool
    {
        $month = (int) ($payload['month'] ?? 0);
        $year = (int) ($payload['year'] ?? 0);

        if ($month < 1 || $month > 12 || $year < 2000) {
            return false;
        }

        $target = sprintf('%04d-%02d-01', $year, $month);

        return Stock::where('user_id', $userId)
            ->where('stock_date', $target)
            ->where('is_init', true)
            ->exists();
    }

    private function unitSaved(array $payload): bool
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            return false;
        }

        return UnitType::where('name', $name)->exists();
    }

    private function unitEditSaved(array $payload): bool
    {
        $id = (int) ($payload['unit_type_id'] ?? 0);
        if ($id <= 0) {
            return false;
        }

        $unit = UnitType::find($id);
        if (!$unit) {
            return false;
        }

        if (isset($payload['name']) && $unit->name !== $payload['name']) {
            return false;
        }

        return true;
    }
}
