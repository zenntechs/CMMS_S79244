<?php

use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = DB::connection()->getDatabaseName();
$environment = app()->environment();

if ($environment !== 'testing' || ! str_ends_with($database, '_test')) {
    fwrite(STDERR, "Refusing to run concurrency check outside the isolated test database (env={$environment}, db={$database}).\n");
    exit(1);
}

$chief = User::where('email', 'chief@cmms.test')->firstOrFail();
$worker = __DIR__.'/stock-idempotency-worker.php';

/**
 * @return array{exit_codes: array<int, int>, results: array<int, array<string, mixed>|null>}
 */
function runPair(string $operation, string $itemCode, string $actorEmail, string $key, string $quantity, ?string $workOrderReference = null): array
{
    $startAt = (string) (microtime(true) + 1.0);

    $processes = [];
    for ($i = 0; $i < 2; $i++) {
        $command = implode(' ', array_map('escapeshellarg', array_filter([
            PHP_BINARY,
            __DIR__.'/stock-idempotency-worker.php',
            $operation,
            $itemCode,
            $actorEmail,
            $key,
            $quantity,
            $startAt,
            $workOrderReference ?? '',
        ], fn ($value) => $value !== null)));

        $pipes = [];
        $process = proc_open($command, [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, __DIR__.'/..');

        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start worker process.');
        }

        $processes[] = ['resource' => $process, 'pipes' => $pipes];
    }

    $exitCodes = [];
    $results = [];

    foreach ($processes as $index => $entry) {
        $stdout = stream_get_contents($entry['pipes'][1]);
        $stderr = stream_get_contents($entry['pipes'][2]);
        fclose($entry['pipes'][1]);
        fclose($entry['pipes'][2]);
        $exitCodes[$index] = proc_close($entry['resource']);
        $decoded = json_decode(trim((string) $stdout), true);
        $results[$index] = is_array($decoded) ? $decoded : ['status' => 'invalid_output', 'stdout' => $stdout, 'stderr' => $stderr];
    }

    return ['exit_codes' => $exitCodes, 'results' => $results];
}

function createItem(string $prefix, string $quantity): SpareItem
{
    return SpareItem::create([
        'code' => $prefix.'-'.strtoupper(Str::random(8)),
        'description' => 'Concurrency check fixture',
        'unit' => 'piece',
        'quantity_on_hand' => $quantity,
        'reorder_level' => '0.00',
        'is_active' => true,
    ]);
}

function requestRows(SpareItem $item): int
{
    return DB::table('stock_movement_requests')->where('spare_item_id', $item->id)->count();
}

function movementRows(SpareItem $item): int
{
    return DB::table('spare_movements')->where('spare_item_id', $item->id)->count();
}

function balanceOf(SpareItem $item): string
{
    return (string) SpareItem::whereKey($item->id)->value('quantity_on_hand');
}

$summary = [];

// A. Same key, same payload, simultaneous receipt.
$item = createItem('CONC-A', '0.00');
$key = (string) Str::uuid();
$pair = runPair('receipt', $item->code, $chief->email, $key, '5.00');
$summary['A_same_key_same_payload_receipt'] = [
    'results' => $pair['results'],
    'exit_codes' => $pair['exit_codes'],
    'movements' => movementRows($item),
    'requests' => requestRows($item),
    'balance' => balanceOf($item),
];

// B. Same key, different payload, simultaneous receipt.
$item = createItem('CONC-B', '0.00');
$key = (string) Str::uuid();
$startAt = (string) (microtime(true) + 1.0);
$processes = [];
foreach (['4.00', '6.00'] as $quantity) {
    $command = implode(' ', array_map('escapeshellarg', [
        PHP_BINARY, $worker, 'receipt', $item->code, $chief->email, $key, $quantity, $startAt,
    ]));
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, __DIR__.'/..');
    $processes[] = ['resource' => $process, 'pipes' => $pipes];
}
$results = [];
foreach ($processes as $index => $entry) {
    $stdout = stream_get_contents($entry['pipes'][1]);
    fclose($entry['pipes'][1]);
    fclose($entry['pipes'][2]);
    proc_close($entry['resource']);
    $results[$index] = json_decode(trim((string) $stdout), true);
}
$summary['B_same_key_different_payload_receipt'] = [
    'results' => $results,
    'movements' => movementRows($item),
    'requests' => requestRows($item),
    'balance' => balanceOf($item),
];

// C. Different keys, identical payload, simultaneous receipt.
$item = createItem('CONC-C', '0.00');
$key = (string) Str::uuid();
$startAt = (string) (microtime(true) + 1.0);
$processes = [];
foreach ([$key, (string) Str::uuid()] as $scenarioKey) {
    $command = implode(' ', array_map('escapeshellarg', [
        PHP_BINARY, $worker, 'receipt', $item->code, $chief->email, $scenarioKey, '2.00', $startAt,
    ]));
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, __DIR__.'/..');
    $processes[] = ['resource' => $process, 'pipes' => $pipes];
}
$results = [];
foreach ($processes as $index => $entry) {
    $stdout = stream_get_contents($entry['pipes'][1]);
    fclose($entry['pipes'][1]);
    fclose($entry['pipes'][2]);
    proc_close($entry['resource']);
    $results[$index] = json_decode(trim((string) $stdout), true);
}
$summary['C_different_keys_identical_payload_receipt'] = [
    'results' => $results,
    'movements' => movementRows($item),
    'requests' => requestRows($item),
    'balance' => balanceOf($item),
];

// D. Different keys, insufficient combined stock, simultaneous issue.
$item = createItem('CONC-D', '5.00');
$workOrder = WorkOrder::where('reference', 'WO-0002')->firstOrFail();
$startAt = (string) (microtime(true) + 1.0);
$processes = [];
foreach ([(string) Str::uuid(), (string) Str::uuid()] as $scenarioKey) {
    $command = implode(' ', array_map('escapeshellarg', [
        PHP_BINARY, $worker, 'issue', $item->code, $chief->email, $scenarioKey, '4.00', $startAt,
        $workOrder->reference,
    ]));
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, __DIR__.'/..');
    $processes[] = ['resource' => $process, 'pipes' => $pipes];
}
$results = [];
foreach ($processes as $index => $entry) {
    $stdout = stream_get_contents($entry['pipes'][1]);
    fclose($entry['pipes'][1]);
    fclose($entry['pipes'][2]);
    proc_close($entry['resource']);
    $results[$index] = json_decode(trim((string) $stdout), true);
}
$summary['D_different_keys_insufficient_combined_stock_issue'] = [
    'results' => $results,
    'movements' => movementRows($item),
    'requests' => requestRows($item),
    'balance' => balanceOf($item),
];

// E. Same key, same payload, simultaneous issue.
$item = createItem('CONC-E', '5.00');
$key = (string) Str::uuid();
$pair = runPair('issue', $item->code, $chief->email, $key, '2.00', $workOrder->reference);
$summary['E_same_key_same_payload_issue'] = [
    'results' => $pair['results'],
    'exit_codes' => $pair['exit_codes'],
    'movements' => movementRows($item),
    'requests' => requestRows($item),
    'balance' => balanceOf($item),
];

echo json_encode([
    'environment' => $environment,
    'database' => $database,
    'summary' => $summary,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
