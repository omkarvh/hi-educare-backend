<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Controllers;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpQuestion;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaper;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpImport;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QPGDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $schoolId = $request->user()->school_id;

        $stats = [
            'total_questions'  => QpQuestion::where('school_id', $schoolId)->active()->count(),
            'total_papers'     => QpPaper::where('school_id', $schoolId)->count(),
            'generated_papers' => QpPaper::where('school_id', $schoolId)->whereNotNull('pdf_path')->count(),
            'draft_papers'     => QpPaper::where('school_id', $schoolId)->whereNull('pdf_path')->count(),
            'recent_imports'   => QpImport::where('school_id', $schoolId)->count(),
        ];

        $recentPapers = QpPaper::where('school_id', $schoolId)
            ->with(['subject', 'schoolClass'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $classes = SchoolClass::orderedByLevel()->get();
        $subjects = Subject::orderBy('name')->get();

        return view('apps.tools.question-paper-generator.index', compact('stats', 'recentPapers', 'classes', 'subjects'));
    }
}
