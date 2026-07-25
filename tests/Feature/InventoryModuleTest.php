<?php

namespace Tests\Feature;

use App\Http\Controllers\School\Inventory\GoodsReceivedController;
use App\Http\Controllers\School\Inventory\ItemController;
use App\Http\Controllers\School\Inventory\ItemIssueController;
use App\Http\Controllers\School\Inventory\PurchaseOrderController;
use App\Http\Controllers\School\Inventory\SalesController;
use App\Http\Controllers\School\Inventory\StockAdjustmentController;
use App\Http\Controllers\School\Inventory\SupplierPaymentController;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventorySale;
use App\Models\InventorySupplier;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Exercises the core inventory business rules (Phases 1–3) by invoking the
 * controllers directly with an authenticated school user. Runs against the dev
 * MySQL database inside a rolled-back transaction, so nothing persists.
 */
class InventoryModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();

        $this->user = User::where('school_id', $this->school->id)->first()
            ?? User::create([
                'name' => 'Inv Test User',
                'email' => 'inv_test_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'),
                'user_type' => 'school_admin',
                'school_id' => $this->school->id,
            ]);

        $this->actingAs($this->user);
    }

    /** Build a request carrying our authenticated user as resolver. */
    private function req(array $data): Request
    {
        $r = Request::create('/', 'POST', $data);
        $r->setUserResolver(fn () => $this->user);
        return $r;
    }

    private function makeItem(array $overrides = []): InventoryItem
    {
        return InventoryItem::create(array_merge([
            'name' => 'Test Item ' . uniqid(),
            'item_type' => 'consumable',
            'unit' => 'pcs',
            'stock_quantity' => 0,
            'minimum_stock_level' => 0,
            'is_active' => true,
        ], $overrides));
    }

    public function test_item_store_auto_generates_sku(): void
    {
        $cat = InventoryItemCategory::create(['name' => 'Test Cat', 'type' => 'consumable']);

        $res = (new ItemController())->store($this->req([
            'name' => 'Auto SKU Item',
            'inventory_item_category_id' => $cat->id,
            'item_type' => 'consumable',
            'unit' => 'pcs',
            'stock_quantity' => 5,
        ]));

        $item = InventoryItem::where('name', 'Auto SKU Item')->where('school_id', $this->school->id)->first();
        $this->assertNotNull($item);
        $this->assertStringStartsWith('INV', $item->sku);
        $this->assertSame(5, $item->stock_quantity);
    }

    public function test_issue_decrements_and_return_restores_stock(): void
    {
        $item = $this->makeItem(['stock_quantity' => 10]);
        $dept = Department::create(['name' => 'Test Dept ' . uniqid()]);

        (new ItemIssueController())->store($this->req([
            'inventory_item_id' => $item->id,
            'issued_to_type' => 'department',
            'issued_to_id' => $dept->id,
            'quantity' => 4,
            'issue_date' => now()->toDateString(),
        ]));

        $this->assertSame(6, $item->fresh()->stock_quantity);

        $issue = $item->issues()->latest()->first();
        $this->assertSame('issued', $issue->status);

        (new ItemIssueController())->update($issue);

        $this->assertSame(10, $item->fresh()->stock_quantity);
        $this->assertSame('returned', $issue->fresh()->status);
    }

    public function test_stock_adjustment_deducts_and_guards_negative(): void
    {
        $item = $this->makeItem(['stock_quantity' => 5]);
        $controller = new StockAdjustmentController();

        $controller->store($this->req([
            'inventory_item_id' => $item->id,
            'direction' => 'deduct',
            'quantity' => 3,
            'reason' => 'damaged',
        ]));
        $this->assertSame(2, $item->fresh()->stock_quantity);

        // Over-deduct is blocked; stock must stay at 2.
        $controller->store($this->req([
            'inventory_item_id' => $item->id,
            'direction' => 'deduct',
            'quantity' => 10,
            'reason' => 'lost',
        ]));
        $this->assertSame(2, $item->fresh()->stock_quantity);
    }

    public function test_sale_computes_totals_decrements_stock_and_refund_restores(): void
    {
        $item = $this->makeItem(['stock_quantity' => 10, 'item_type' => 'saleable', 'selling_price' => 100]);

        (new SalesController())->store($this->req([
            'billing_mode' => 'school',
            'buyer_type' => 'walk_in',
            'buyer_name' => 'Walk Test',
            'payment_mode' => 'cash',
            'items' => [
                ['inventory_item_id' => $item->id, 'quantity' => 2, 'unit_price' => 100, 'discount' => 0, 'tax_rate' => 18],
            ],
        ]));

        $sale = InventorySale::where('school_id', $this->school->id)->latest()->first();
        $this->assertNotNull($sale);
        $this->assertEqualsWithDelta(200.00, (float) $sale->total_amount, 0.01);
        $this->assertEqualsWithDelta(36.00, (float) $sale->tax_amount, 0.01);
        $this->assertEqualsWithDelta(236.00, (float) $sale->net_amount, 0.01);
        $this->assertNotEmpty($sale->invoice_number);
        $this->assertSame(8, $item->fresh()->stock_quantity);

        (new SalesController())->refund($sale);
        $this->assertSame('refunded', $sale->fresh()->status);
        $this->assertSame(10, $item->fresh()->stock_quantity);
    }

    public function test_purchase_order_approve_then_receive_updates_stock_cost_and_status(): void
    {
        $supplier = InventorySupplier::create(['name' => 'Test Supplier', 'supplier_type' => 'general', 'is_active' => true]);
        $item = $this->makeItem(['stock_quantity' => 0, 'unit_price' => 0]);

        $poController = new PurchaseOrderController();
        $poController->store($this->req([
            'inventory_supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'items' => [
                ['inventory_item_id' => $item->id, 'quantity_ordered' => 10, 'unit_cost' => 50, 'tax_rate' => 0],
            ],
        ]));

        $po = InventoryPurchaseOrder::where('school_id', $this->school->id)->latest()->first();
        $this->assertSame('draft', $po->status);
        $this->assertEqualsWithDelta(500.00, (float) $po->total_amount, 0.01);

        $poController->approve($po);
        $this->assertSame('sent', $po->fresh()->status);

        // Receive everything.
        (new GoodsReceivedController())->store($this->req([
            'received_date' => now()->toDateString(),
            'lines' => [
                ['po_item_id' => $po->items()->first()->id, 'quantity_received' => 10, 'quantity_rejected' => 0],
            ],
        ]), $po->fresh());

        $this->assertSame(10, $item->fresh()->stock_quantity);
        $this->assertEqualsWithDelta(50.00, (float) $item->fresh()->unit_price, 0.01);
        $this->assertSame('received', $po->fresh()->status);
    }

    public function test_supplier_payment_is_recorded(): void
    {
        $supplier = InventorySupplier::create(['name' => 'Pay Supplier', 'supplier_type' => 'general', 'is_active' => true]);

        (new SupplierPaymentController())->store($this->req([
            'inventory_supplier_id' => $supplier->id,
            'amount' => 1500,
            'payment_mode' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
        ]));

        $this->assertDatabaseHas('inventory_supplier_payments', [
            'school_id' => $this->school->id,
            'inventory_supplier_id' => $supplier->id,
            'amount' => 1500.00,
        ]);
    }
}
