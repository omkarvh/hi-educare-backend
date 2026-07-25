<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventorySale;

class InvoiceController extends Controller
{
    /**
     * Printable invoice. Header switches between the school and the vendor
     * when billing_mode = vendor_on_behalf (CBSE pass-through collection).
     */
    public function show(InventorySale $sale)
    {
        $sale->load(['items', 'vendor', 'createdBy']);
        $school = auth()->user()->school;

        return view('school.inventory.sales.invoice', compact('sale', 'school'));
    }
}
