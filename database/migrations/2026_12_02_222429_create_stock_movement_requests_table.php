<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_movement_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('operation_type', 20);
            $table->uuid('idempotency_key');
            $table->char('request_fingerprint', 64);
            $table->foreignUuid('spare_item_id')->constrained('spare_items')->restrictOnDelete();
            $table->foreignUuid('work_order_id')->nullable()->constrained('work_orders')->restrictOnDelete();
            $table->foreignUuid('spare_movement_id')->nullable()->constrained('spare_movements')->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(
                ['actor_id', 'operation_type', 'idempotency_key'],
                'stock_movement_requests_actor_operation_key_unique'
            );
            $table->index('spare_movement_id');
        });

        DB::statement(
            "ALTER TABLE stock_movement_requests ADD CONSTRAINT stock_movement_requests_operation_check
             CHECK (operation_type IN ('receipt','issue','adjustment'))"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movement_requests');
    }
};
