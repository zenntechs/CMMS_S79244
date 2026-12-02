<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssueSpareRequest;
use App\Models\SpareItem;
use App\Models\WorkOrder;
use App\Services\SpareMovementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class WorkOrderSpareController extends Controller
{
    public function store(IssueSpareRequest $request, WorkOrder $workOrder, SpareMovementService $service): RedirectResponse
    {
        $this->authorize('issueSpare', $workOrder);

        $spareItem = SpareItem::findOrFail($request->validated()['spare_item_id']);

        try {
            $result = $service->issue(
                $spareItem,
                $workOrder,
                $request->validated()['quantity'],
                $request->user(),
                $request->validated()['reason'] ?? null,
                $request->validated()['idempotency_key'],
            );
        } catch (ValidationException $exception) {
            return redirect()->back()->withInput()->withErrors($exception->errors());
        } catch (AuthorizationException $exception) {
            return redirect()->back()->withInput()->withErrors(['work_order' => $exception->getMessage()]);
        }

        return redirect()->route('work-orders.show', $workOrder)
            ->with('status', $result->replayed ? 'This spare issue was already processed.' : 'Spare part issued to work order.');
    }
}
