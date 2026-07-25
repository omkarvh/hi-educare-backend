<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\InventoryGoodsReceivedNote;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Models\InventoryItemIssue;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventorySale;
use App\Models\InventoryStockAdd;
use App\Models\InventoryStockAdjustment;
use App\Models\InventorySupplier;
use App\Models\InventorySupplierPayment;
use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use App\Services\InventoryInvoiceNumberService;
use App\Services\SequentialNumberService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Seeds realistic demo data for the Inventory module into the FIRST school.
 * Re-running clears the prior inventory demo rows for that school first, so it
 * is safe to repeat.
 *
 *   php artisan db:seed --class=InventoryDemoSeeder
 */
class InventoryDemoSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->orderBy('id')->first();
        if (!$school) {
            $this->command?->error('No school found — create a school first.');
            return;
        }

        $sid = $school->id;
        $userId = User::where('school_id', $sid)->value('id');

        $this->command?->info("Seeding inventory demo data for school #{$sid} ({$school->name})…");

        DB::transaction(function () use ($school, $sid, $userId) {
            $this->clear($sid);

            // --- Categories --------------------------------------------------
            $cat = [];
            foreach ([
                ['Stationery', 'consumable', 'fas fa-pen'],
                ['Lab Supplies', 'consumable', 'fas fa-flask'],
                ['Medical / First Aid', 'consumable', 'fas fa-briefcase-medical'],
                ['Sports Equipment', 'consumable', 'fas fa-futbol'],
                ['Uniforms', 'saleable', 'fas fa-tshirt'],
                ['Books', 'saleable', 'fas fa-book'],
            ] as [$name, $type, $icon]) {
                $cat[$name] = InventoryItemCategory::create([
                    'school_id' => $sid, 'name' => $name, 'type' => $type, 'icon' => $icon,
                ]);
            }

            // --- Suppliers ---------------------------------------------------
            $sup = [];
            $sup['general'] = InventorySupplier::create(['school_id' => $sid, 'name' => 'Sharma Stationers', 'contact_person' => 'Rakesh Sharma', 'phone' => '9810011223', 'email' => 'sales@sharmastationers.in', 'address' => '14 Nehru Market, Delhi', 'gstin' => '07ABCDE1234F1Z5', 'supplier_type' => 'general', 'is_active' => true]);
            $sup['lab'] = InventorySupplier::create(['school_id' => $sid, 'name' => 'EduLab Scientific', 'contact_person' => 'Meera Iyer', 'phone' => '9900112233', 'email' => 'info@edulab.in', 'address' => 'Plot 9, Industrial Area, Pune', 'gstin' => '27LMNOP6789Q1Z2', 'supplier_type' => 'medical', 'is_active' => true]);
            $sup['books'] = InventorySupplier::create(['school_id' => $sid, 'name' => 'Vidya Book House', 'contact_person' => 'Anil Gupta', 'phone' => '9001234567', 'email' => 'orders@vidyabooks.in', 'address' => 'Book Bazaar, Lucknow', 'gstin' => '09VIDYA1234B1Z9', 'pan' => 'VIDYA1234B', 'supplier_type' => 'book_vendor', 'is_active' => true]);
            $sup['uniform'] = InventorySupplier::create(['school_id' => $sid, 'name' => 'Crisp Uniforms Co.', 'contact_person' => 'Sunita Rao', 'phone' => '9112223344', 'email' => 'hello@crispuniforms.in', 'address' => 'Tailor Street, Mumbai', 'gstin' => '27CRISP5678U1Z4', 'supplier_type' => 'uniform_vendor', 'is_active' => true]);

            // --- Items -------------------------------------------------------
            // [name, category, type, unit, unit_price, selling_price, stock, min, expiry_offset_days|null]
            $defs = [
                ['A4 Copier Paper (Ream)', 'Stationery', 'consumable', 'ream', 220, null, 120, 30, null],
                ['Whiteboard Marker', 'Stationery', 'consumable', 'pcs', 18, null, 9, 25, null],            // low
                ['Blue Ballpoint Pen', 'Stationery', 'consumable', 'box', 240, null, 40, 10, null],
                ['Chart Paper', 'Stationery', 'consumable', 'pcs', 8, null, 300, 50, null],
                ['Litmus Paper Pack', 'Lab Supplies', 'consumable', 'pkt', 95, null, 14, 15, 20],            // expiring soon + low
                ['Test Tubes', 'Lab Supplies', 'consumable', 'box', 450, null, 22, 5, null],
                ['Distilled Water (L)', 'Lab Supplies', 'consumable', 'litre', 35, null, 60, 20, 120],
                ['Antiseptic Liquid', 'Medical / First Aid', 'consumable', 'bottle', 85, null, 8, 12, -10],   // expired + low
                ['Adhesive Bandages', 'Medical / First Aid', 'consumable', 'box', 60, null, 30, 10, 15],      // expiring soon
                ['Paracetamol Strip', 'Medical / First Aid', 'consumable', 'pkt', 25, null, 5, 8, -5],        // expired + low
                ['Football', 'Sports Equipment', 'consumable', 'pcs', 650, null, 12, 4, null],
                ['Cricket Ball', 'Sports Equipment', 'consumable', 'pcs', 180, null, 3, 6, null],             // low
                ['School Shirt (M)', 'Uniforms', 'saleable', 'pcs', 240, 380, 80, 20, null],
                ['School Trouser (M)', 'Uniforms', 'saleable', 'pcs', 300, 460, 65, 20, null],
                ['House T-Shirt', 'Uniforms', 'saleable', 'pcs', 150, 250, 18, 25, null],                     // low
                ['Class 5 Maths Textbook', 'Books', 'saleable', 'pcs', 180, 240, 100, 15, null],
                ['Class 5 Science Textbook', 'Books', 'saleable', 'pcs', 190, 250, 90, 15, null],
                ['Practical Notebook', 'Books', 'saleable', 'pcs', 35, 55, 200, 40, null],
            ];

            $items = [];
            foreach ($defs as $i => $d) {
                [$name, $catName, $type, $unit, $cost, $sell, $stock, $min, $expOff] = $d;
                $item = InventoryItem::create([
                    'school_id' => $sid,
                    'inventory_item_category_id' => $cat[$catName]->id,
                    'name' => $name,
                    'sku' => 'INV' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                    'item_type' => $type,
                    'unit' => $unit,
                    'unit_price' => $cost,
                    'selling_price' => $sell,
                    'stock_quantity' => $stock,
                    'minimum_stock_level' => $min,
                    'expiry_date' => $expOff === null ? null : Carbon::today()->addDays($expOff),
                    'barcode' => '890' . str_pad((string) ($i + 1), 10, '0', STR_PAD_LEFT),
                    'is_active' => true,
                ]);
                $items[$name] = $item;
            }

            // --- Stock-in history -------------------------------------------
            foreach (['A4 Copier Paper (Ream)' => $sup['general'], 'Test Tubes' => $sup['lab'], 'School Shirt (M)' => $sup['uniform']] as $name => $supplier) {
                InventoryStockAdd::create([
                    'school_id' => $sid,
                    'inventory_item_id' => $items[$name]->id,
                    'inventory_supplier_id' => $supplier->id,
                    'quantity' => 50,
                    'date' => Carbon::today()->subDays(12),
                    'cost' => 50 * (float) $items[$name]->unit_price,
                    'description' => 'Opening stock purchase',
                ]);
            }

            // --- Adjustments -------------------------------------------------
            InventoryStockAdjustment::create(['school_id' => $sid, 'inventory_item_id' => $items['Chart Paper']->id, 'quantity_change' => -12, 'reason' => 'damaged', 'notes' => 'Water damage in store room', 'adjusted_by' => $userId]);
            InventoryStockAdjustment::create(['school_id' => $sid, 'inventory_item_id' => $items['Distilled Water (L)']->id, 'quantity_change' => 10, 'reason' => 'correction', 'notes' => 'Stock count correction', 'adjusted_by' => $userId]);

            // --- Issues (staff / student / department) ----------------------
            $staff = Staff::where('school_id', $sid)->first();
            $student = Student::where('school_id', $sid)->first();
            $dept = Department::where('school_id', $sid)->first();

            if ($staff) {
                $this->issue($sid, $items['Whiteboard Marker'], 'staff', $staff->id, 3, $userId, 'issued');
            }
            if ($student) {
                $this->issue($sid, $items['Practical Notebook'], 'student', $student->id, 2, $userId, 'returned');
            }
            if ($dept) {
                $this->issue($sid, $items['A4 Copier Paper (Ream)'], 'department', $dept->id, 5, $userId, 'issued');
            }

            // --- Sales (POS) -------------------------------------------------
            // School-billed sale to a student.
            $this->sale($school, $sid, $userId, 'school', null, $student ? 'student' : 'walk_in', $student?->id, 'Demo Buyer', [
                [$items['School Shirt (M)'], 2, 380, 0, 5],
                [$items['Practical Notebook'], 3, 55, 0, 5],
            ], 'cash');

            // Another school-billed walk-in sale.
            $this->sale($school, $sid, $userId, 'school', null, 'walk_in', null, 'Parent (Walk-in)', [
                [$items['House T-Shirt'], 1, 250, 20, 5],
            ], 'upi');

            // Vendor-on-behalf sale (books) — collected for Vidya Book House.
            $this->sale($school, $sid, $userId, 'vendor_on_behalf', $sup['books']->id, $student ? 'student' : 'walk_in', $student?->id, 'Demo Buyer', [
                [$items['Class 5 Maths Textbook'], 1, 240, 0, 0],
                [$items['Class 5 Science Textbook'], 1, 250, 0, 0],
            ], 'cash');

            // --- Procurement: a fully-received PO with GRN + payment --------
            $this->receivedPurchaseOrder($school, $sid, $userId, $sup['general'], [
                [$items['Blue Ballpoint Pen'], 20, 240, 12],
                [$items['Chart Paper'], 100, 8, 0],
            ]);

            // A draft PO awaiting approval.
            $this->draftPurchaseOrder($school, $sid, $userId, $sup['lab'], [
                [$items['Test Tubes'], 10, 450, 18],
                [$items['Litmus Paper Pack'], 30, 95, 12],
            ]);
        });

        $this->command?->info('Inventory demo data seeded ✅');
    }

    private function clear(int $sid): void
    {
        // Children cascade from these school-scoped parents.
        InventorySupplierPayment::where('school_id', $sid)->delete();
        InventoryGoodsReceivedNote::where('school_id', $sid)->delete();   // cascades grn_items
        InventoryPurchaseOrder::where('school_id', $sid)->delete();       // cascades po_items
        InventorySale::where('school_id', $sid)->delete();                // cascades sale_items
        InventoryStockAdjustment::where('school_id', $sid)->delete();
        InventoryItemIssue::where('school_id', $sid)->delete();
        InventoryStockAdd::where('school_id', $sid)->delete();
        InventoryItem::where('school_id', $sid)->delete();
        InventorySupplier::where('school_id', $sid)->delete();
        InventoryItemCategory::where('school_id', $sid)->delete();
    }

    private function issue(int $sid, InventoryItem $item, string $type, int $toId, int $qty, ?int $userId, string $status): void
    {
        InventoryItemIssue::create([
            'school_id' => $sid,
            'inventory_item_id' => $item->id,
            'issued_to_type' => $type,
            'issued_to_id' => $toId,
            'issued_by' => $userId,
            'quantity' => $qty,
            'issue_date' => Carbon::today()->subDays(3),
            'return_date' => $status === 'returned' ? Carbon::today()->subDay() : null,
            'status' => $status,
        ]);

        // Issued items reduce stock; returned ones net to zero.
        if ($status === 'issued') {
            $item->decrement('stock_quantity', $qty);
        }
    }

    private function sale(School $school, int $sid, ?int $userId, string $mode, ?int $vendorId, string $buyerType, ?int $buyerId, string $buyerName, array $lines, string $payment): void
    {
        $gross = 0; $disc = 0; $tax = 0;
        $rows = [];
        foreach ($lines as [$item, $qty, $price, $lineDisc, $rate]) {
            $sub = $price * $qty;
            $taxable = max(0, $sub - $lineDisc);
            $lineTax = round($taxable * $rate / 100, 2);
            $gross += $sub; $disc += $lineDisc; $tax += $lineTax;
            $rows[] = ['inventory_item_id' => $item->id, 'item_name' => $item->name, 'quantity' => $qty, 'unit_price' => $price, 'discount' => $lineDisc, 'tax_rate' => $rate, 'tax_amount' => $lineTax, 'line_total' => round($taxable + $lineTax, 2)];
            $item->decrement('stock_quantity', min($qty, $item->stock_quantity));
        }

        $sale = InventorySale::create([
            'school_id' => $sid,
            'invoice_number' => app(InventoryInvoiceNumberService::class)->generate($school),
            'billing_mode' => $mode,
            'vendor_id' => $vendorId,
            'buyer_type' => $buyerType,
            'buyer_id' => $buyerType === 'walk_in' ? null : $buyerId,
            'buyer_name' => $buyerName,
            'total_amount' => round($gross, 2),
            'discount_amount' => round($disc, 2),
            'tax_amount' => round($tax, 2),
            'net_amount' => round($gross - $disc + $tax, 2),
            'payment_mode' => $payment,
            'status' => 'completed',
            'created_by' => $userId,
            'created_at' => Carbon::now()->subDays(rand(0, 6)),
        ]);
        foreach ($rows as $r) {
            $sale->items()->create($r);
        }
    }

    /** Create an approved PO, fully receive it (GRN + stock + cost), and pay it. */
    private function receivedPurchaseOrder(School $school, int $sid, ?int $userId, InventorySupplier $supplier, array $lines): void
    {
        $po = $this->makePo($school, $sid, $userId, $supplier, $lines, 'draft');
        $po->update(['status' => 'sent', 'approved_by' => $userId, 'approved_at' => Carbon::now()->subDays(4)]);

        $grn = InventoryGoodsReceivedNote::create([
            'school_id' => $sid,
            'grn_number' => app(SequentialNumberService::class)->generate($school, 'GRN', InventoryGoodsReceivedNote::class, 'grn_number'),
            'inventory_purchase_order_id' => $po->id,
            'received_date' => Carbon::today()->subDays(2),
            'received_by' => $userId,
        ]);

        foreach ($po->items as $poItem) {
            $grn->items()->create([
                'inventory_item_id' => $poItem->inventory_item_id,
                'inventory_purchase_order_item_id' => $poItem->id,
                'item_name' => $poItem->item_name,
                'quantity_received' => $poItem->quantity_ordered,
            ]);
            $poItem->update(['quantity_received' => $poItem->quantity_ordered]);
            if ($poItem->item) {
                $poItem->item->increment('stock_quantity', $poItem->quantity_ordered);
                $poItem->item->update(['unit_price' => $poItem->unit_cost]);
            }
        }
        $po->refresh()->refreshReceiptStatus();

        // Part payment against the PO.
        InventorySupplierPayment::create([
            'school_id' => $sid,
            'inventory_supplier_id' => $supplier->id,
            'inventory_purchase_order_id' => $po->id,
            'amount' => round((float) $po->total_amount * 0.6, 2),
            'payment_mode' => 'bank_transfer',
            'reference_number' => 'UTR' . rand(100000, 999999),
            'payment_date' => Carbon::today()->subDay(),
            'notes' => 'Advance against PO',
            'created_by' => $userId,
        ]);
    }

    private function draftPurchaseOrder(School $school, int $sid, ?int $userId, InventorySupplier $supplier, array $lines): void
    {
        $this->makePo($school, $sid, $userId, $supplier, $lines, 'draft');
    }

    private function makePo(School $school, int $sid, ?int $userId, InventorySupplier $supplier, array $lines, string $status): InventoryPurchaseOrder
    {
        $sub = 0; $tax = 0; $rows = [];
        foreach ($lines as [$item, $qty, $cost, $rate]) {
            $lineSub = $cost * $qty;
            $lineTax = round($lineSub * $rate / 100, 2);
            $sub += $lineSub; $tax += $lineTax;
            $rows[] = ['inventory_item_id' => $item->id, 'item_name' => $item->name, 'quantity_ordered' => $qty, 'quantity_received' => 0, 'unit_cost' => $cost, 'tax_rate' => $rate, 'tax_amount' => $lineTax, 'line_total' => round($lineSub + $lineTax, 2)];
        }

        $po = InventoryPurchaseOrder::create([
            'school_id' => $sid,
            'po_number' => app(SequentialNumberService::class)->generate($school, 'PO', InventoryPurchaseOrder::class, 'po_number'),
            'inventory_supplier_id' => $supplier->id,
            'status' => $status,
            'order_date' => Carbon::today()->subDays(5),
            'expected_delivery_date' => Carbon::today()->addDays(3),
            'sub_total' => round($sub, 2),
            'tax_amount' => round($tax, 2),
            'total_amount' => round($sub + $tax, 2),
            'created_by' => $userId,
        ]);
        foreach ($rows as $r) {
            $po->items()->create($r);
        }

        return $po;
    }
}
