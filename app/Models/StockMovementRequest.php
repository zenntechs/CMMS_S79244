<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'actor_id',
    'operation_type',
    'idempotency_key',
    'request_fingerprint',
    'spare_item_id',
    'work_order_id',
    'spare_movement_id',
    'created_at',
])]
class StockMovementRequest extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<SpareItem, $this>
     */
    public function spareItem(): BelongsTo
    {
        return $this->belongsTo(SpareItem::class, 'spare_item_id');
    }

    /**
     * @return BelongsTo<WorkOrder, $this>
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'work_order_id');
    }

    /**
     * @return BelongsTo<SpareMovement, $this>
     */
    public function spareMovement(): BelongsTo
    {
        return $this->belongsTo(SpareMovement::class, 'spare_movement_id');
    }
}
