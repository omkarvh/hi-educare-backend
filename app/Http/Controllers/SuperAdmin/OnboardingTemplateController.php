<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\OnboardingTemplateRequest;
use App\Models\OnboardingTemplate;
use App\Models\OnboardingTemplateItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * SuperAdmin CRUD for the region-aware onboarding template catalog.
 * Routes are guarded by the root_admin middleware (platform-global data).
 *
 * @see \App\Services\Onboarding\SchoolProvisioningService
 * @see docs/dynamic-onboarding-templates-plan.md
 */
class OnboardingTemplateController extends Controller
{
    public function index(): View
    {
        $templates = OnboardingTemplate::withCount('items')
            ->orderBy('country_code')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(50);

        return view('superadmin.onboarding-templates.index', compact('templates'));
    }

    public function create(): View
    {
        return view('superadmin.onboarding-templates.create', [
            'template' => new OnboardingTemplate(['is_active' => true]),
            'itemTypes' => $this->itemTypeLabels(),
        ]);
    }

    public function store(OnboardingTemplateRequest $request): RedirectResponse
    {
        $template = OnboardingTemplate::create($this->headerData($request));
        $this->syncItems($template, $request->input('items', []));

        return redirect()
            ->route('superadmin.onboarding-templates.index')
            ->with('success', "Template \"{$template->name}\" created.");
    }

    public function edit(OnboardingTemplate $onboardingTemplate): View
    {
        $onboardingTemplate->load('items');

        return view('superadmin.onboarding-templates.edit', [
            'template' => $onboardingTemplate,
            'itemTypes' => $this->itemTypeLabels(),
        ]);
    }

    public function update(OnboardingTemplateRequest $request, OnboardingTemplate $onboardingTemplate): RedirectResponse
    {
        $onboardingTemplate->update($this->headerData($request));
        $this->syncItems($onboardingTemplate, $request->input('items', []));

        return redirect()
            ->route('superadmin.onboarding-templates.index')
            ->with('success', "Template \"{$onboardingTemplate->name}\" updated.");
    }

    public function destroy(OnboardingTemplate $onboardingTemplate): RedirectResponse
    {
        $onboardingTemplate->delete();

        return redirect()
            ->route('superadmin.onboarding-templates.index')
            ->with('success', 'Template deleted.');
    }

    /** @return array<string,mixed> */
    private function headerData(OnboardingTemplateRequest $request): array
    {
        $name = $request->input('name');

        return [
            'name'         => $name,
            'slug'         => $request->filled('slug') ? Str::slug($request->input('slug')) : Str::slug($name),
            'country_code' => $request->filled('country_code') ? strtoupper($request->input('country_code')) : null,
            'board'        => $request->input('board'),
            'description'  => $request->input('description'),
            'is_active'    => $request->boolean('is_active'),
            'is_default'   => $request->boolean('is_default'),
            'sort_order'   => (int) $request->input('sort_order', 0),
        ];
    }

    /**
     * Replace the template's items with the submitted set (rebuild is simplest and
     * keeps ordering deterministic).
     *
     * @param  array<int,array<string,mixed>>  $items
     */
    private function syncItems(OnboardingTemplate $template, array $items): void
    {
        $template->items()->delete();

        $sort = 0;
        foreach ($items as $row) {
            $type = $row['type'] ?? null;
            $label = trim((string) ($row['label'] ?? ''));
            if (! $type || $label === '') {
                continue;
            }

            $template->items()->create([
                'type'       => $type,
                'label'      => $label,
                'icon'       => $row['icon'] ?? null,
                'payload'    => $this->buildPayload($type, $row),
                'sort_order' => $sort++,
            ]);
        }
    }

    /**
     * Convert the friendly per-type form fields into the stored JSON payload.
     *
     * @param  array<string,mixed>  $row
     * @return array<string,mixed>
     */
    private function buildPayload(string $type, array $row): array
    {
        return match ($type) {
            OnboardingTemplateItem::TYPE_CLASS_GROUP => [
                'classes'  => $this->lines($row['classes'] ?? ''),
                'sections' => $this->csv($row['sections'] ?? 'A') ?: ['A'],
            ],
            OnboardingTemplateItem::TYPE_SUBJECT_GROUP => [
                'type'     => $row['subject_type'] ?? 'compulsory',
                'subjects' => $this->lines($row['subjects'] ?? ''),
            ],
            OnboardingTemplateItem::TYPE_GRADE_SCALE => [
                'bands' => $this->parseBands($row['bands'] ?? ''),
            ],
            OnboardingTemplateItem::TYPE_FEE_TYPE => [
                'types' => $this->lines($row['types'] ?? ''),
            ],
            OnboardingTemplateItem::TYPE_TERM_SET => [
                'session_format' => $row['session_format'] ?? null,
                'terms'          => $this->lines($row['terms'] ?? ''),
            ],
            default => [],
        };
    }

    /** Split a textarea into a trimmed, non-empty list (one item per line). */
    private function lines(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $value) ?: [])));
    }

    /** Split a comma-separated string into a trimmed, non-empty list. */
    private function csv(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    /**
     * Parse "Name,Min,Max" grade band lines into structured rows.
     *
     * @return array<int,array{name:string,min:float,max:float}>
     */
    private function parseBands(string $value): array
    {
        $bands = [];
        foreach ($this->lines($value) as $line) {
            $parts = array_map('trim', explode(',', $line));
            if (($parts[0] ?? '') === '') {
                continue;
            }
            $bands[] = [
                'name' => $parts[0],
                'min'  => (float) ($parts[1] ?? 0),
                'max'  => (float) ($parts[2] ?? 0),
            ];
        }

        return $bands;
    }

    /** @return array<string,string> */
    private function itemTypeLabels(): array
    {
        return [
            OnboardingTemplateItem::TYPE_CLASS_GROUP   => 'Classes & Sections',
            OnboardingTemplateItem::TYPE_SUBJECT_GROUP => 'Subjects',
            OnboardingTemplateItem::TYPE_GRADE_SCALE   => 'Grading Scale',
            OnboardingTemplateItem::TYPE_FEE_TYPE      => 'Fee Types',
            OnboardingTemplateItem::TYPE_TERM_SET      => 'Academic Terms',
        ];
    }
}
