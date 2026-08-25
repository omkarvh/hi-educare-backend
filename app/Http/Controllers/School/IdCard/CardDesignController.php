<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\IdCard;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\View\View;

/**
 * Card Designs — the ID Cards module's own view of the template library,
 * showing only card designs (student + staff) instead of every certificate,
 * marksheet and receipt template the school owns.
 *
 * Editing still happens in the shared Canvas Designer / Summernote editors —
 * this page is a filtered shelf, not a second editor.
 */
class CardDesignController extends Controller
{
    public function index(): View
    {
        $designs = Certificate::with('readyTemplate')
            ->whereIn('category', ['id_card', 'staff_id_card'])
            ->orderBy('name')
            ->get();

        return view('school.id-cards.designs', [
            'studentDesigns' => $designs->where('category', 'id_card')->values(),
            'staffDesigns' => $designs->where('category', 'staff_id_card')->values(),
        ]);
    }
}
