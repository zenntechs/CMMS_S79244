<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\AuditEvent;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use App\Models\WorkOrder;
use App\ValueObjects\StockMovementResult;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SpareMovementService
{
    public function receipt(
        SpareItem $spareItem,
        string $quantity,
        User $actor,
        ?string $reason,
        string $idempotencyKey,
    ): StockMovementResult {
        return DB::transaction(function () use ($spareItem, $quantity, $actor, $reason, $idempotencyKey): StockMovementResult {
            $item = SpareItem::query()->lockForUpdate()->findOrFail($spareItem->id);

            if (! $item->is_active) {
                throw ValidationException::withMessages([
                    'spare_item_id' => 'Stock cannot be received for an inactive spare item.',
                ]);
            }

            $replay = $this->claimOrReplay('receipt', $item, null, $quantity, $reason, $actor, $idempotencyKey);

            if ($replay !== null) {
                return new StockMovementResult($replay, true);
            }

            $delta = bcadd($quantity, '0', 2);

            if (bccomp($delta, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Receipt quantity must be greater than zero.',
                ]);
            }

            $balance = bcadd((string) $item->quantity_on_hand, $delta, 2);

            $item->forceFill(['quantity_on_hand' => $balance])->save();

            $movement = SpareMovement::create([
                'spare_item_id' => $item->id,
                'work_order_id' => null,
                'movement_type' => MovementType::Receipt,
                'quantity_delta' => $delta,
                'balance_after' => $balance,
                'actor_id' => $actor->id,
                'reason' => $reason,
                'occurred_at' => now(),
            ]);

            AuditEvent::create([
                'actor_id' => $actor->id,
                'action' => 'spare.received',
                'entity_type' => 'spare_item',
                'entity_id' => $item->id,
                'before' => ['quantity_on_hand' => (string) $item->getOriginal('quantity_on_hand')],
                'after' => ['quantity_on_hand' => $balance],
                'reason' => $reason,
            ]);

            $this->recordMovement('receipt', $actor, $idempotencyKey, $movement);

            return new StockMovementResult($movement);
        });
    }

    public function adjust(
        SpareItem $spareItem,
        string $quantityDelta,
        User $actor,
        string $reason,
        string $idempotencyKey,
    ): StockMovementResult {
        return DB::transaction(function () use ($spareItem, $quantityDelta, $actor, $reason, $idempotencyKey): StockMovementResult {
            $item = SpareItem::query()->lockForUpdate()->findOrFail($spareItem->id);

            if (! $item->is_active) {
                throw ValidationException::withMessages([
                    'spare_item_id' => 'Stock cannot be adjusted for an inactive spare item.',
                ]);
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A reason is required for a stock adjustment.',
                ]);
            }

            $replay = $this->claimOrReplay('adjustment', $item, null, $quantityDelta, $reason, $actor, $idempotencyKey);

            if ($replay !== null) {
                return new StockMovementResult($replay, true);
            }

            $delta = bcadd($quantityDelta, '0', 2);

            if (bccomp($delta, '0', 2) === 0) {
                throw ValidationException::withMessages([
                    'quantity_delta' => 'Adjustment quantity must not be zero.',
                ]);
            }

            $balance = bcadd((string) $item->quantity_on_hand, $delta, 2);

            if (bccomp($balance, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    'quantity_delta' => 'Adjustment would result in negative stock.',
                ]);
            }

            $item->forceFill(['quantity_on_hand' => $balance])->save();

            $movement = SpareMovement::create([
                'spare_item_id' => $item->id,
                'work_order_id' => null,
                'movement_type' => MovementType::Adjustment,
                'quantity_delta' => $delta,
                'balance_after' => $balance,
                'actor_id' => $actor->id,
                'reason' => $reason,
                'occurred_at' => now(),
            ]);

            AuditEvent::create([
                'actor_id' => $actor->id,
                'action' => 'spare.adjusted',
                'entity_type' => 'spare_item',
                'entity_id' => $item->id,
                'before' => ['quantity_on_hand' => (string) $item->getOriginal('quantity_on_hand')],
                'after' => ['quantity_on_hand' => $balance],
                'reason' => $reason,
            ]);

            $this->recordMovement('adjustment', $actor, $idempotencyKey, $movement);

            return new StockMovementResult($movement);
        });
    }

    public function issue(
        SpareItem $spareItem,
        WorkOrder $workOrder,
        string $quantity,
        User $actor,
        ?string $reason,
        string $idempotencyKey,
    ): StockMovementResult {
        return DB::transaction(function () use ($spareItem, $workOrder, $quantity, $actor, $reason, $idempotencyKey): StockMovementResult {
            $lockedWorkOrder = WorkOrder::query()->lockForUpdate()->findOrFail($workOrder->id);

            if (! $lockedWorkOrder->state->isActive()) {
                throw ValidationException::withMessages([
                    'work_order' => 'Spare parts can only be issued to an active work order.',
                ]);
            }

            if (! $actor->isChiefEngineer() && $lockedWorkOrder->assigned_to !== $actor->id) {
                throw new AuthorizationException('Only the assigned technician or the Chief Engineer may issue spares to this work order.');
            }

            $item = SpareItem::query()->lockForUpdate()->findOrFail($spareItem->id);

            if (! $item->is_active) {
                throw ValidationException::withMessages([
                    'spare_item_id' => 'Inactive spare items cannot be issued.',
                ]);
            }

            $replay = $this->claimOrReplay('issue', $item, $lockedWorkOrder, $quantity, $reason, $actor, $idempotencyKey);

            if ($replay !== null) {
                return new StockMovementResult($replay, true);
            }

            $qty = bcadd($quantity, '0', 2);

            if (bccomp($qty, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Issue quantity must be greater than zero.',
                ]);
            }

            $delta = bcsub('0', $qty, 2);
            $balance = bcadd((string) $item->quantity_on_hand, $delta, 2);

            if (bccomp($balance, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient stock for this issue.',
                ]);
            }

            $item->forceFill(['quantity_on_hand' => $balance])->save();

            $movement = SpareMovement::create([
                'spare_item_id' => $item->id,
                'work_order_id' => $lockedWorkOrder->id,
                'movement_type' => MovementType::Issue,
                'quantity_delta' => $delta,
                'balance_after' => $balance,
                'actor_id' => $actor->id,
                'reason' => $reason,
                'occurred_at' => now(),
            ]);

            AuditEvent::create([
                'actor_id' => $actor->id,
                'action' => 'spare.issued',
                'entity_type' => 'work_order',
                'entity_id' => $lockedWorkOrder->id,
                'before' => ['quantity_on_hand' => (string) $item->getOriginal('quantity_on_hand')],
                'after' => ['quantity_on_hand' => $balance, 'spare_item_id' => $item->id],
                'reason' => $reason,
            ]);

            $this->recordMovement('issue', $actor, $idempotencyKey, $movement);

            return new StockMovementResult($movement);
        });
    }

    /**
     * Atomically claim an idempotency key or return the movement recorded by the
     * original successful request. A null return means the key was newly claimed.
     */
    private function claimOrReplay(
        string $operation,
        SpareItem $spareItem,
        ?WorkOrder $workOrder,
        string $quantity,
        ?string $reason,
        User $actor,
        string $idempotencyKey,
    ): ?SpareMovement {
        $fingerprint = $this->fingerprint($operation, $spareItem, $workOrder, $quantity, $reason);

        $claimed = DB::table('stock_movement_requests')->insertOrIgnore([
            'id' => (string) Str::uuid(),
            'actor_id' => $actor->id,
            'operation_type' => $operation,
            'idempotency_key' => $idempotencyKey,
            'request_fingerprint' => $fingerprint,
            'spare_item_id' => $spareItem->id,
            'work_order_id' => $workOrder?->id,
            'spare_movement_id' => null,
            'created_at' => now(),
        ]);

        if ($claimed === 1) {
            return null;
        }

        $existing = DB::table('stock_movement_requests')
            ->where('actor_id', $actor->id)
            ->where('operation_type', $operation)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing === null) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'This stock request could not be verified. Please try again.',
            ]);
        }

        if (! hash_equals((string) $existing->request_fingerprint, $fingerprint)) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'This request key was already used with different stock details.',
            ]);
        }

        $movement = $existing->spare_movement_id === null
            ? null
            : SpareMovement::query()->find($existing->spare_movement_id);

        if ($movement === null) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'This stock request could not be verified. Please try again.',
            ]);
        }

        return $movement;
    }

    private function recordMovement(
        string $operation,
        User $actor,
        string $idempotencyKey,
        SpareMovement $movement,
    ): void {
        DB::table('stock_movement_requests')
            ->where('actor_id', $actor->id)
            ->where('operation_type', $operation)
            ->where('idempotency_key', $idempotencyKey)
            ->update(['spare_movement_id' => $movement->id]);
    }

    private function fingerprint(
        string $operation,
        SpareItem $spareItem,
        ?WorkOrder $workOrder,
        string $quantity,
        ?string $reason,
    ): string {
        $normalizedReason = $reason === null ? null : trim($reason);

        if ($normalizedReason === '') {
            $normalizedReason = null;
        }

        return hash('sha256', json_encode([
            'operation' => $operation,
            'spare_item_id' => $spareItem->id,
            'work_order_id' => $workOrder?->id,
            'quantity' => bcadd($quantity, '0', 2),
            'reason' => $normalizedReason,
        ], JSON_THROW_ON_ERROR));
    }
}
