<?php

namespace App\Services;

use App\Models\ClinicalRecord;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * All stock changes go through here so the stock figure, the batches and the log always agree.
 * Withdrawals use first-expiry-first-out and never touch expired batches.
 */
class Inventory
{
    /** Batches that can still be used (not expired). */
    public static function usable(Builder|\Illuminate\Database\Eloquent\Relations\HasMany $q)
    {
        return $q->where('quantity', '>', 0)
            ->where(fn ($w) => $w->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()));
    }

    /** Medicines with `available` = usable (unexpired) stock. */
    public static function withAvailable(Builder $q): Builder
    {
        return $q->withSum(['batches as available' => fn ($b) => self::usable($b)], 'quantity');
    }

    /** Opening stock or a delivery: adds a batch. */
    public static function receive(Medicine $medicine, int $qty, array $batch, ?User $by, string $type = 'receipt', ?string $reference = null, ?string $reason = null): StockMovement
    {
        if ($qty <= 0) {
            throw new RuntimeException('Quantity must be more than zero.');
        }

        return DB::transaction(function () use ($medicine, $qty, $batch, $by, $type, $reference, $reason) {
            $m = Medicine::whereKey($medicine->id)->lockForUpdate()->first();

            $supplier = \App\Models\Supplier::ensure($batch['supplier'] ?? null);
            $b = MedicineBatch::create([
                'medicine_id' => $m->id,
                'batch_no' => $batch['batch_no'] ?? null,
                'expiry_date' => $batch['expiry_date'] ?? null,
                'quantity' => $qty,
                'unit_cost' => $batch['unit_cost'] ?? $m->unit_cost,
                'supplier' => $supplier?->name,
                'supplier_id' => $supplier?->id,
            ]);

            if (! empty($batch['unit_cost'])) {
                $m->unit_cost = $batch['unit_cost'];
            }
            $m->stock_on_hand += $qty;
            $m->save();

            return StockMovement::create([
                'medicine_id' => $m->id, 'batch_id' => $b->id, 'type' => $type, 'quantity' => $qty,
                'balance_after' => $m->stock_on_hand, 'reference' => $reference, 'reason' => $reason, 'user_id' => $by?->id,
            ]);
        });
    }

    /** Manual adjustment. In-types add to a chosen batch (or a new one); out-types remove from a batch or FEFO. */
    public static function adjust(Medicine $medicine, string $type, int $qty, ?int $batchId, string $reason, ?User $by, ?string $reference = null): array
    {
        $dir = StockMovement::TYPES[$type][1] ?? 0;
        if (! $dir || $qty <= 0) {
            throw new RuntimeException('Invalid adjustment.');
        }

        return DB::transaction(function () use ($medicine, $type, $qty, $batchId, $reason, $by, $reference, $dir) {
            $m = Medicine::whereKey($medicine->id)->lockForUpdate()->first();
            $moves = [];

            if ($dir > 0) {
                $b = $batchId ? MedicineBatch::where('medicine_id', $m->id)->lockForUpdate()->findOrFail($batchId) : MedicineBatch::create(['medicine_id' => $m->id, 'quantity' => 0, 'unit_cost' => $m->unit_cost]);
                $b->increment('quantity', $qty);
                $m->stock_on_hand += $qty;
                $m->save();
                $moves[] = self::log($m, $b->id, $type, $qty, $reason, $reference, $by);
            } else {
                // Expired stock is removed from expired batches; other removals use the chosen batch or FEFO (any batch).
                $query = MedicineBatch::where('medicine_id', $m->id)->where('quantity', '>', 0)->lockForUpdate();
                if ($batchId) {
                    $query->whereKey($batchId);
                } elseif ($type === 'expired') {
                    $query->whereDate('expiry_date', '<', today());
                }
                $batches = $query->orderByRaw('expiry_date IS NULL, expiry_date ASC')->orderBy('id')->get();

                if ($batches->sum('quantity') < $qty) {
                    throw new RuntimeException('Only '.$batches->sum('quantity').' '.$m->unit_label.' available '.($batchId ? 'in that batch' : ($type === 'expired' ? 'in expired batches' : 'in stock')).'.');
                }

                $left = $qty;
                foreach ($batches as $b) {
                    if ($left <= 0) break;
                    $take = min($left, $b->quantity);
                    $b->decrement('quantity', $take);
                    $m->stock_on_hand -= $take;
                    $left -= $take;
                    $moves[] = self::log($m, $b->id, $type, -$take, $reason, $reference, $by);
                }
                $m->save();
            }

            return $moves;
        });
    }

    /**
     * Withdraw stock for a signed clerking. Rows marked "give from clinic stock" with enough usable stock
     * are dispensed; others stay on the prescription (to buy elsewhere) and stock is not touched.
     *
     * @return array{given: int, not_given: int}
     */
    public static function dispense(ClinicalRecord $record, ?User $by): array
    {
        $given = 0;
        $notGiven = 0;

        DB::transaction(function () use ($record, $by, &$given, &$notGiven) {
            $rows = $record->prescriptions ?? [];
            $ref = $record->appointment?->reference;

            foreach ($rows as $i => $row) {
                $qty = (int) ($row['quantity'] ?? 0);
                if (empty($row['medicine_id']) || $qty <= 0 || empty($row['dispense']) || ! empty($row['dispensed'])) {
                    continue;
                }

                $m = Medicine::whereKey($row['medicine_id'])->lockForUpdate()->first();
                $batches = $m ? self::usable(MedicineBatch::where('medicine_id', $m->id))->lockForUpdate()
                    ->orderByRaw('expiry_date IS NULL, expiry_date ASC')->orderBy('id')->get() : collect();

                if (! $m || ! $m->is_active || $batches->sum('quantity') < $qty) {
                    $rows[$i]['dispensed'] = 0;
                    $rows[$i]['stock_note'] = 'insufficient';
                    $notGiven++;

                    continue;
                }

                $left = $qty;
                foreach ($batches as $b) {
                    if ($left <= 0) break;
                    $take = min($left, $b->quantity);
                    $b->decrement('quantity', $take);
                    $m->stock_on_hand -= $take;
                    $left -= $take;
                    self::log($m, $b->id, 'dispense', -$take, 'Prescribed by '.($by?->display_name ?? $by?->name ?? 'clinician'), $ref, $by, $record);
                }
                $m->save();

                $rows[$i]['dispensed'] = $qty;
                $rows[$i]['dispensed_at'] = now()->toDateTimeString();
                unset($rows[$i]['stock_note']);
                $given++;
            }

            $record->forceFill(['prescriptions' => $rows])->save();
        });

        return ['given' => $given, 'not_given' => $notGiven];
    }

    /** Put a dispense back into stock (e.g. dispensed in error). */
    public static function reverse(StockMovement $move, string $reason, ?User $by): StockMovement
    {
        if ($move->type !== 'dispense') {
            throw new RuntimeException('Only dispensing can be reversed. Use an adjustment for other corrections.');
        }
        if (StockMovement::where('reference', 'reversal:'.$move->id)->exists()) {
            throw new RuntimeException('This dispense has already been reversed.');
        }

        return DB::transaction(function () use ($move, $reason, $by) {
            $m = Medicine::whereKey($move->medicine_id)->lockForUpdate()->first();
            $qty = abs($move->quantity);
            $b = $move->batch_id ? MedicineBatch::whereKey($move->batch_id)->lockForUpdate()->first() : null;
            $b ??= MedicineBatch::create(['medicine_id' => $m->id, 'quantity' => 0]);
            $b->increment('quantity', $qty);
            $m->stock_on_hand += $qty;
            $m->save();

            return self::log($m, $b->id, 'reversal', $qty, $reason, 'reversal:'.$move->id, $by, null, $move->appointment_id);
        });
    }

    private static function log(Medicine $m, ?int $batchId, string $type, int $qty, ?string $reason, ?string $reference, ?User $by, ?ClinicalRecord $record = null, ?int $appointmentId = null): StockMovement
    {
        return StockMovement::create([
            'medicine_id' => $m->id,
            'batch_id' => $batchId,
            'type' => $type,
            'quantity' => $qty,
            'balance_after' => $m->stock_on_hand,
            'reason' => $reason,
            'reference' => $reference,
            'appointment_id' => $record?->appointment_id ?? $appointmentId,
            'clinical_record_id' => $record?->id,
            'user_id' => $by?->id,
        ]);
    }

    /** Medicines for the prescribing search box. */
    public static function forPrescribing(): array
    {
        return self::withAvailable(Medicine::active())->orderBy('name')->get()
            ->map(function (Medicine $m) {
                $arr = $m->toSearchArray();
                $arr['stock'] = (int) ($m->available ?? 0);
                $arr['status'] = $arr['stock'] <= 0 ? 'out' : ($arr['stock'] <= $m->reorder_level ? 'low' : 'ok');

                return $arr;
            })->all();
    }
}
