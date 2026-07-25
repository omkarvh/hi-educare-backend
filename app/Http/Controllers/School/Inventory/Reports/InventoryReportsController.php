<?php

namespace App\Http\Controllers\School\Inventory\Reports;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class InventoryReportsController extends Controller
{
    /**
     * Reports hub — a landing page that links to every inventory report,
     * grouped by area (Stock & Items / Transactions / Sales / Procurement).
     */
    public function index(): View
    {
        return view('school.inventory.reports.index');
    }
}
