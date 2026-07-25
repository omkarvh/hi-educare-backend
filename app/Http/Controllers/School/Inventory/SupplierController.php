<?php

namespace App\Http\Controllers\School\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventorySupplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = InventorySupplier::latest()->get();
        return view('school.inventory.suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('school.inventory.suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'gstin' => 'nullable|string|max:20',
            'pan' => 'nullable|string|max:15',
            'supplier_type' => 'required|in:general,book_vendor,uniform_vendor,medical,other',
            'is_active' => 'nullable|boolean',
        ]);

        try {
            InventorySupplier::create($validated);
            return redirect()->route('school.inventory.suppliers.index')->with('success', 'Supplier added successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to create supplier.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to add supplier. Please try again.');
        }
    }

    public function edit(InventorySupplier $supplier)
    {
        return view('school.inventory.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, InventorySupplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'gstin' => 'nullable|string|max:20',
            'pan' => 'nullable|string|max:15',
            'supplier_type' => 'required|in:general,book_vendor,uniform_vendor,medical,other',
            'is_active' => 'nullable|boolean',
        ]);

        try {
            $supplier->update($validated);
            return redirect()->route('school.inventory.suppliers.index')->with('success', 'Supplier updated successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to update supplier.', ['id' => $supplier->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to update supplier. Please try again.');
        }
    }

    public function destroy(InventorySupplier $supplier)
    {
        // Check if supplier has associated stock records
        $stockCount = $supplier->stockAdds()->count();
        if ($stockCount > 0) {
            return back()->with('error', "Cannot delete this supplier. It has {$stockCount} stock record(s) associated. Please remove them first.");
        }

        try {
            $supplier->delete();
            return back()->with('success', 'Supplier deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Inventory: Failed to delete supplier.', ['id' => $supplier->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete supplier. Please try again.');
        }
    }
}