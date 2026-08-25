<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Survey;

use App\Enums\Survey\QuestionType;
use App\Http\Controllers\Controller;
use App\Models\Survey\Survey;
use App\Services\Survey\SurveyTemplateLibrary;
use App\Support\AcademicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Prebuilt survey templates (P4). The gallery lets an admin start from a
 * professionally-worded template (parent satisfaction, NPS, teacher evaluation…)
 * that becomes an editable draft in one click — questions, anonymity and
 * suggested audience pre-filled, then dropped into the normal builder.
 */
class SurveyTemplateController extends Controller
{
    public function index(): View
    {
        Gate::authorize('create', Survey::class);

        return view('school.survey.templates', ['templates' => SurveyTemplateLibrary::all()]);
    }

    public function use(Request $request, string $key): RedirectResponse
    {
        Gate::authorize('create', Survey::class);

        $template = SurveyTemplateLibrary::find($key);
        abort_if($template === null, 404);

        $survey = DB::transaction(function () use ($template, $request) {
            $survey = Survey::create([
                'academic_session_id' => AcademicContext::effectiveId(),
                'created_by'          => $request->user()->id,
                'kind'                => $template['kind'],
                'title'               => $template['name'],
                'description'         => $template['description'],
                'is_anonymous'        => $template['is_anonymous'],
                'audience_type'       => $template['audience'],
                'status'              => 'draft',
                'settings'            => ['one_per_device' => true],
            ]);

            foreach (array_values($template['questions']) as $order => $q) {
                $survey->questions()->create($this->buildQuestion($order, $q));
            }

            $this->attachSuggestedRoles($survey, $template['suggested_roles'] ?? []);

            return $survey;
        });

        return redirect()
            ->route('school.survey.edit', $survey)
            ->with('success', 'Draft created from the "' . $template['name'] . '" template. Review, tweak the audience, then publish.');
    }

    /**
     * @param array<string, mixed> $q
     * @return array<string, mixed>
     */
    private function buildQuestion(int $order, array $q): array
    {
        $type = QuestionType::from($q['type']);
        $options = null;

        if ($type->needsOptions()) {
            $options = ['choices' => collect($q['choices'] ?? [])
                ->map(fn ($label) => ['id' => (string) Str::uuid(), 'label' => $label])
                ->values()->all()];
        } elseif ($type === QuestionType::Rating) {
            $options = ['min' => (int) ($q['min'] ?? 1), 'max' => (int) ($q['max'] ?? 5)];
        }

        return [
            'order'       => $order,
            'type'        => $type->value,
            'prompt'      => $q['prompt'],
            'is_required' => (bool) ($q['required'] ?? false),
            'options'     => $options,
        ];
    }

    /** Attach the template's suggested roles as targets, for roles that exist in this school. */
    private function attachSuggestedRoles(Survey $survey, array $roleNames): void
    {
        foreach ($roleNames as $name) {
            $role = Role::where('name', $name)->first();
            if ($role) {
                $survey->targets()->create(['targetable_type' => Role::class, 'targetable_id' => $role->id]);
            }
        }
    }
}
