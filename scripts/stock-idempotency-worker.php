<?php

use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\SpareMovementService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = DB::connection()->getDatabaseName();
$environment = app()->environment();

if ($environment !== 'testing' || ! str_ends_with($database, '_test')) {
    fwrite(STDERR, "Refusing to run a stock concurrency worker outside the isolated test database (env={$environment}, db={$database}).\n");
    exit(1);
}

[$script, $operation, $itemCode, $actorEmail, $key, $quantity, $startAt, $workOrderReference] = $argv + array_fill(0, 8, null);

while (microtime(true) < (float) $startAt) {
    usleep(1000);
}

$item = SpareItem::where('code', $itemCode)->firstOrFail();
$actor = User::where('email', $actorEmail)->firstOrFail();
$service = app(SpareMovementService::class);

try {
    $result = match ($operation) {
        'receipt' => $service->receipt($item, $quantity, $actor, null, $key),
        'issue' => $service->issue(
            $item,
            WorkOrder::where('reference', $workOrderReference)->firstOrFail(),
            $quantity,
            $actor,
            null,
            $key,
        ),
        default => throw new RuntimeException('Unknown operation.'),
    };

    echo json_encode([
        'status' => 'success',
        'replayed' => $result->replayed,
        'movement_id' => $result->movement->id,
    ], JSON_THROW_ON_ERROR);
} catch (ValidationException $exception) {
    echo json_encode([
        'status' => 'validation_error',
        'errors' => $exception->errors(),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    echo json_encode([
        'status' => 'error',
        'message' => $exception->getMessage(),
    ], JSON_THROW_ON_ERROR);
}
