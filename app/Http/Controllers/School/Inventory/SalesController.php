<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventorySale;
use App\Models\InventorySaleItem;
use App\Models\InventorySupplier;
use App\Models\Staff;
use App\Models\Student;
use App\Services\InventoryInvoiceNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $sales = InventorySale::with('vendor')->latest()->get();

        return view('school.inventory.sales.index', compact('sales'));
    }

    public function create()
    {
        // Sellable stock: active items with quantity on hand.
        $items = InventoryItem::active()
            ->where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'barcode', 'unit', 'stock_quantity', 'selling_price', 'unit_price']);

        $vendors = InventorySupplier::active()->orderBy('name')->get(['id', 'name']);
        
        // Handle validation failure: fetch the previously selected student to pre-populate Select2
        $students = collect();
        if (old('buyer_type') === 'student' && old('buyer_id')) {
            $student = Student::find(old('buyer_id'));
            if ($student) {
                $students->push($student);
            }
        }
        
        $staff = Staff::with('user')->get();

        $paymentModes = ['cash', 'upi', 'card', 'wallet', 'bank_transfer'];

        return view('school.inventory.sales.create', compact('items', 'vendors', 'students', 'staff', 'paymentModes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'billing_mode'           => 'required|in:school,vendor_on_behalf',
            'vendor_id'              => 'required_if:billing_mode,vendor_on_behalf|nullable|exists:inventory_suppliers,id',
            'buyer_type'             => 'required|in:student,staff,walk_in',
            'buyer_id'               => 'required_unless:buyer_type,walk_in|nullable|integer',
            'buyer_name'             => 'required_if:buyer_type,walk_in|nullable|string|max:255',
            'payment_mode'           => 'required|in:cash,upi,card,wallet,bank_transfer',
            'payment_reference'      => 'nullable|string|max:255',
            'discount_amount'        => 'nullable|numeric|min:0',
            'notes'                  => 'nullable|string|max:1000',
            'items'                  => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity'       => 'required|integer|min:1',
            'items.*.unit_price'     => 'required|numeric|min:0',
            'items.*.discount'       => 'nullable|numeric|min:0',
            'items.*.tax_rate'       => 'nullable|numeric|min:0|max:100',
        ]);

        // Resolve & snapshot the buyer label.
        $buyerName = $this->resolveBuyerName($validated);
        if ($buyerName === false) {
            return back()->withInput()->with('error', 'The selected buyer could not be found.');
        }

        try {
            $sale = DB::transaction(function () use ($validated, $buyerName, $request) {
                $lines = [];
                $gross = 0.0;
                $lineDiscountTotal = 0.0;
                $taxTotal = 0.0;

                foreach ($validated['items'] as $row) {
                    /** @var InventoryItem $item */
                    $item = InventoryItem::where('id', $row['inventory_item_id'])->lockForUpdate()->firstOrFail();

                    $qty = (int) $row['quantity'];
                    if ($item->stock_quantity < $qty) {
                        throw new \RuntimeException("Insufficient stock for \"{$item->name}\". Available: {$item->stock_quantity} {$item->unit}.");
                    }

                    $unitPrice = round((float) $row['unit_price'], 2);
                    $lineDiscount = round((float) ($row['discount'] ?? 0), 2);
                    $taxRate = round((float) ($row['tax_rate'] ?? 0), 2);

                    $lineSubtotal = $unitPrice * $qty;
                    $taxable = max(0, $lineSubtotal - $lineDiscount);
                    $lineTax = round($taxable * $taxRate / 100, 2);
                    $lineTotal = round($taxable + $lineTax, 2);

                    $gross += $lineSubtotal;
                    $lineDiscountTotal += $lineDiscount;
                    $taxTotal += $lineTax;

                    $lines[] = [
                        'inventory_item_id' => $item->id,
                        'item_name'         => $item->name,
                        'quantity'          => $qty,
                        'unit_price'        => $unitPrice,
                        'discount'          => $lineDiscount,
                        'tax_rate'          => $taxRate,
                        'tax_amount'        => $lineTax,
                        'line_total'        => $lineTotal,
                    ];

                    $item->decrement('stock_quantity', $qty);
                }

                $overallDiscount = round((float) ($validated['discount_amount'] ?? 0), 2);
                $discountTotal = round($lineDiscountTotal + $overallDiscount, 2);
                $net = round($gross - $lineDiscountTotal + $taxTotal - $overallDiscount, 2);
                if ($net < 0) {
                    throw new \RuntimeException('Discount cannot exceed the bill total.');
                }

                $invoiceNumber = app(InventoryInvoiceNumberService::class)->generate($request->user()->school);

                $sale = InventorySale::create([
                    'invoice_number'    => $invoiceNumber,
                    'billing_mode'      => $validated['billing_mode'],
                    'vendor_id'         => $validated['billing_mode'] === 'vendor_on_behalf' ? $validated['vendor_id'] : null,
                    'buyer_type'        => $validated['buyer_type'],
                    'buyer_id'          => $validated['buyer_type'] === 'walk_in' ? null : $validated['buyer_id'],
                    'buyer_name'        => $buyerName,
                    'total_amount'      => round($gross, 2),
                    'discount_amount'   => $discountTotal,
                    'tax_amount'        => round($taxTotal, 2),
                    'net_amount'        => $net,
                    'payment_mode'      => $validated['payment_mode'],
                    'payment_reference' => $validated['payment_reference'] ?? null,
                    'status'            => 'completed',
                    'created_by'        => auth()->id(),
                    'notes'             => $validated['notes'] ?? null,
                ]);

                foreach ($lines as $line) {
                    $sale->items()->create($line);
                }

                return $sale;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to record sale.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to record sale. Please try again.');
        }

        return redirect()->route('school.inventory.sales.invoice', $sale)->with('success', 'Sale recorded. Invoice ' . $sale->invoice_number . ' generated.');
    }

    public function show(InventorySale $sale)
    {
        $sale->load(['items.item', 'vendor', 'createdBy']);

        return view('school.inventory.sales.show', compact('sale'));
    }

    public function refund(InventorySale $sale)
    {
        if ($sale->status === 'refunded') {
            return back()->with('error', 'This sale has already been refunded.');
        }

        try {
            DB::transaction(function () use ($sale) {
                foreach ($sale->items as $line) {
                    if ($line->item) {
                        $line->item()->increment('stock_quantity', $line->quantity);
                    }
                }
                $sale->update(['status' => 'refunded']);
            });
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to refund sale.', ['sale_id' => $sale->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to refund sale. Please try again.');
        }

        return back()->with('success', 'Sale refunded and stock restored.');
    }

    /**
     * Vendor Collections report — amounts collected on behalf of each vendor.
     */
    public function vendorCollections()
    {
        $collections = InventorySale::with('vendor')
            ->where('billing_mode', 'vendor_on_behalf')
            ->where('status', 'completed')
            ->get()
            ->groupBy('vendor_id')
            ->map(function ($sales) {
                return (object) [
                    'vendor'      => $sales->first()->vendor,
                    'sale_count'  => $sales->count(),
                    'total'       => $sales->sum('net_amount'),
                    'last_sale'   => $sales->max('created_at'),
                ];
            })
            ->sortByDesc('total')
            ->values();

        return view('school.inventory.sales.vendor_collections', compact('collections'));
    }

    /**
     * Resolve and snapshot the buyer's display name; returns false if invalid.
     *
     * @return string|false
     */
    private function resolveBuyerName(array $validated)
    {
        if ($validated['buyer_type'] === 'walk_in') {
            return $validated['buyer_name'] ?: 'Walk-in Customer';
        }

        $class = InventorySale::BUYER_MODELS[$validated['buyer_type']] ?? null;
        if (!$class) {
            return false;
        }

        $buyer = $class::find($validated['buyer_id']);
        if (!$buyer) {
            return false;
        }

        return match ($validated['buyer_type']) {
            'staff'   => $buyer->user?->name ?? ('Staff #' . $buyer->id),
            'student' => $buyer->full_name . ($buyer->admission_no ? ' (' . $buyer->admission_no . ')' : ''),
            default   => (string) $validated['buyer_id'],
        };
    }
}
