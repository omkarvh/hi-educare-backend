<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\OnboardingTemplateItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route is already guarded by the root_admin middleware.
        return true;
    }

    public function rules(): array
    {
        $templateId = $this->route('onboardingTemplate')?->id;

        return [
            'name'         => ['required', 'string', 'max:255'],
            'slug'         => ['nullable', 'string', 'max:255', Rule::unique('onboarding_templates', 'slug')->ignore($templateId)],
            'country_code' => ['nullable', 'string', 'max:8'],
            'board'        => ['nullable', 'string', 'max:100'],
            'description'  => ['nullable', 'string', 'max:1000'],
            'is_active'    => ['nullable', 'boolean'],
            'is_default'   => ['nullable', 'boolean'],
            'sort_order'   => ['nullable', 'integer', 'min:0'],

            'items'                 => ['nullable', 'array'],
            'items.*.type'          => ['required', Rule::in([
                OnboardingTemplateItem::TYPE_CLASS_GROUP,
                OnboardingTemplateItem::TYPE_SUBJECT_GROUP,
                OnboardingTemplateItem::TYPE_GRADE_SCALE,
                OnboardingTemplateItem::TYPE_FEE_TYPE,
                OnboardingTemplateItem::TYPE_TERM_SET,
            ])],
            // Blank-label rows are dropped by the controller, so this is nullable.
            'items.*.label'         => ['nullable', 'string', 'max:255'],
            'items.*.icon'          => ['nullable', 'string', 'max:100'],
            // Free-text per-type fields parsed in the controller.
            'items.*.classes'       => ['nullable', 'string'],
            'items.*.sections'      => ['nullable', 'string'],
            'items.*.subjects'      => ['nullable', 'string'],
            'items.*.subject_type'  => ['nullable', Rule::in(['compulsory', 'elective'])],
            'items.*.bands'         => ['nullable', 'string'],
            'items.*.types'         => ['nullable', 'string'],
            'items.*.session_format'=> ['nullable', 'string', 'max:50'],
            'items.*.terms'         => ['nullable', 'string'],
        ];
    }
}
