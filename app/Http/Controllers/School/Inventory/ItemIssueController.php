<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\InventoryItemIssue;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ItemIssueController extends Controller
{
    public function index()
    {
        $items = InventoryItem::active()->where('stock_quantity', '>', 0)->orderBy('name')->get();
        $staff = Staff::with('user')->get();
        $students = Student::where('status', 'active')->orderBy('first_name')->get();
        $departments = Department::orderBy('name')->get();
        $issues = InventoryItemIssue::with('item')->latest()->get();

        return view('school.inventory.issues.index', compact('items', 'staff', 'students', 'departments', 'issues'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'issued_to_type'    => 'required|in:staff,student,department',
            'issued_to_id'      => 'required|integer',
            'quantity'          => 'required|integer|min:1',
            'issue_date'        => 'required|date',
            'remarks'           => 'nullable|string|max:500',
        ]);

        // Validate the recipient exists for the chosen type (school-scoped).
        $recipientClass = InventoryItemIssue::ISSUEE_MODELS[$validated['issued_to_type']];
        if (!$recipientClass::whereKey($validated['issued_to_id'])->exists()) {
            return back()->withInput()->with('error', 'The selected recipient could not be found.');
        }

        try {
            DB::beginTransaction();

            $item = InventoryItem::findOrFail($validated['inventory_item_id']);

            if ($item->stock_quantity < $validated['quantity']) {
                DB::rollBack();
                return back()->withInput()->with('error', 'Not enough stock available. Only ' . $item->stock_quantity . ' ' . $item->unit . ' left.');
            }

            InventoryItemIssue::create([
                'inventory_item_id' => $item->id,
                'issued_to_type'    => $validated['issued_to_type'],
                'issued_to_id'      => $validated['issued_to_id'],
                'issued_by'         => auth()->id(),
                'quantity'          => $validated['quantity'],
                'issue_date'        => $validated['issue_date'],
                'status'            => 'issued',
                'remarks'           => $validated['remarks'] ?? null,
            ]);

            $item->decrement('stock_quantity', $validated['quantity']);

            DB::commit();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'The selected item could not be found.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Inventory: Failed to issue item.', ['error' => $e->getMessage(), 'data' => $validated]);
            return back()->withInput()->with('error', 'Failed to issue item. Please try again.');
        }

        return back()->with('success', 'Item issued successfully.');
    }

    public function update(InventoryItemIssue $issue)
    {
        // This method handles "returning" an item
        if ($issue->status == 'returned') {
            return back()->with('error', 'This item has already been returned.');
        }

        try {
            DB::beginTransaction();

            $issue->update([
                'status'      => 'returned',
                'return_date' => now(),
            ]);

            $issue->item()->increment('stock_quantity', $issue->quantity);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Inventory: Failed to return item.', ['issue_id' => $issue->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to return item. Please try again.');
        }

        return back()->with('success', 'Item marked as returned.');
    }
}
