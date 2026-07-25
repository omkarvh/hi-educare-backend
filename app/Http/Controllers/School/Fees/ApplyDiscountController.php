<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeDiscount;
use App\Models\StudentFee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApplyDiscountController extends Controller
{
    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'student_fee_id' => 'required|exists:student_fees,id',
            'fee_discount_id' => 'required|exists:fee_discounts,id',
            'item_ids' => 'nullable|array',
            'item_ids.*' => 'exists:student_fee_items,id',
        ]);

        $studentFee = StudentFee::findOrFail($request->student_fee_id);
        $discount = FeeDiscount::findOrFail($request->fee_discount_id);

        DB::transaction(function () use ($studentFee, $discount, $request) {
            // Determine which items to apply discount to
            $selectedItemIds = $request->input('item_ids', []);
            $items = $studentFee->items;

            if (!empty($selectedItemIds)) {
                // Only apply to selected items (must belong to this group)
                $items = $items->whereIn('id', $selectedItemIds);
            }

            // Calculate total amount of targeted items (for proportional fixed-amount distribution)
            $targetTotal = $items->sum('amount');

            foreach ($items as $item) {
                $itemDiscount = 0;

                if ($discount->type == 'percentage') {
                    $itemDiscount = ($item->amount * $discount->amount) / 100;
                } elseif ($discount->type == 'fixed') {
                    if ($targetTotal > 0) {
                        $weight = $item->amount / $targetTotal;
                        $itemDiscount = $discount->amount * $weight;
                    }
                }

                // Cap discount at item amount (cannot exceed the fee itself)
                $maxDiscount = $item->amount - $item->paid_amount;
                if ($itemDiscount > $maxDiscount) {
                    $itemDiscount = max(0, $maxDiscount);
                }

                $item->discount_amount = $itemDiscount;

                // Recalculate item due
                $finalDue = $item->amount - ($item->paid_amount + $item->discount_amount);
                $item->due_amount = max(0, $finalDue);

                // Update item status
                if ($item->due_amount <= 0.01) {
                    $item->status = 'paid';
                } elseif ($item->paid_amount > 0) {
                    $item->status = 'partial';
                } else {
                    $item->status = 'unpaid';
                }

                $item->save();
            }

            // Recalculate group summary from all children
            $studentFee->recalculate();

            // Log the applied discount in the pivot table
            $totalAppliedDiscount = $studentFee->items()->sum('discount_amount');

            if (!$studentFee->appliedDiscounts()->where('fee_discount_id', $discount->id)->exists()) {
                $studentFee->appliedDiscounts()->attach($discount->id, ['amount' => $totalAppliedDiscount]);
            } else {
                $studentFee->appliedDiscounts()->updateExistingPivot($discount->id, ['amount' => $totalAppliedDiscount]);
            }
        });

        return redirect()->back()->with('success', 'Discount applied successfully.');
    }
}