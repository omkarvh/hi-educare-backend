<?php

namespace Database\Seeders;

use App\Models\OnboardingTemplate;
use App\Models\OnboardingTemplateItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds the starter onboarding-template catalog.
 *
 * The "CBSE India" template ports the presets that previously lived as hardcoded
 * constants in School\OnboardingController. Two extra regions (Kenya CBC, UK) ship
 * as starting points; SuperAdmin manages the catalog from the UI afterwards.
 *
 * Idempotent: matches on slug, replaces items on re-run.
 */
class OnboardingTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->templates() as $def) {
            $template = OnboardingTemplate::updateOrCreate(
                ['slug' => Str::slug($def['name'])],
                [
                    'name'         => $def['name'],
                    'country_code' => $def['country_code'],
                    'board'        => $def['board'] ?? null,
                    'description'  => $def['description'] ?? null,
                    'is_active'    => true,
                    'is_default'   => $def['is_default'] ?? false,
                    'sort_order'   => $def['sort_order'] ?? 0,
                ]
            );

            // Rebuild items so re-running the seeder reflects edits here.
            $template->items()->delete();

            $sort = 0;
            foreach ($def['items'] as $item) {
                OnboardingTemplateItem::create([
                    'onboarding_template_id' => $template->id,
                    'type'                   => $item['type'],
                    'label'                  => $item['label'],
                    'icon'                   => $item['icon'] ?? null,
                    'payload'                => $item['payload'],
                    'sort_order'             => $sort++,
                ]);
            }
        }
    }

    /** @return array<int,array<string,mixed>> */
    private function templates(): array
    {
        return [
            [
                'name'         => 'CBSE India',
                'country_code' => 'IN',
                'board'        => 'CBSE',
                'description'  => 'Standard CBSE structure (Nursery–XII) with India-focused subjects, 10-point grading and common fee heads.',
                'is_default'   => true,
                'sort_order'   => 1,
                'items'        => $this->cbseIndiaItems(),
            ],
            [
                'name'         => 'Kenya CBC',
                'country_code' => 'KE',
                'board'        => 'CBC',
                'description'  => 'Competency-Based Curriculum starter: Pre-Primary and Primary grades with core learning areas.',
                'sort_order'   => 1,
                'items'        => [
                    [
                        'type'    => OnboardingTemplateItem::TYPE_CLASS_GROUP,
                        'label'   => 'CBC Pre-Primary & Primary',
                        'icon'    => 'fa-seedling',
                        'payload' => [
                            'classes'  => ['PP1', 'PP2', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'],
                            'sections' => ['A'],
                        ],
                    ],
                    [
                        'type'    => OnboardingTemplateItem::TYPE_SUBJECT_GROUP,
                        'label'   => 'CBC Learning Areas',
                        'icon'    => 'fa-book',
                        'payload' => [
                            'type'     => 'compulsory',
                            'subjects' => ['English', 'Kiswahili', 'Mathematics', 'Environmental Activities', 'Religious Education', 'Creative Arts', 'Physical & Health Education'],
                        ],
                    ],
                    [
                        'type'    => OnboardingTemplateItem::TYPE_FEE_TYPE,
                        'label'   => 'Common Fees',
                        'icon'    => 'fa-money-bill',
                        'payload' => ['types' => ['Tuition Fee', 'Lunch Fee', 'Transport Fee', 'Activity Fee']],
                    ],
                ],
            ],
            [
                'name'         => 'UK National Curriculum',
                'country_code' => 'GB',
                'board'        => 'National',
                'description'  => 'Key Stage year groups (Reception–Year 11) with core/foundation subjects.',
                'sort_order'   => 1,
                'items'        => [
                    [
                        'type'    => OnboardingTemplateItem::TYPE_CLASS_GROUP,
                        'label'   => 'Primary & Secondary Years',
                        'icon'    => 'fa-school',
                        'payload' => [
                            'classes'  => ['Reception', 'Year 1', 'Year 2', 'Year 3', 'Year 4', 'Year 5', 'Year 6', 'Year 7', 'Year 8', 'Year 9', 'Year 10', 'Year 11'],
                            'sections' => ['A'],
                        ],
                    ],
                    [
                        'type'    => OnboardingTemplateItem::TYPE_SUBJECT_GROUP,
                        'label'   => 'Core & Foundation Subjects',
                        'icon'    => 'fa-book',
                        'payload' => [
                            'type'     => 'compulsory',
                            'subjects' => ['English', 'Mathematics', 'Science', 'History', 'Geography', 'Computing', 'Physical Education', 'Art & Design'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Faithful port of the CLASS_PRESETS / SUBJECT_PRESETS constants plus a
     * CBSE 10-point grade scale and common India fee heads.
     *
     * @return array<int,array<string,mixed>>
     */
    private function cbseIndiaItems(): array
    {
        $classGroups = [
            ['Pre-Primary', 'fa-baby', ['Nursery', 'LKG', 'UKG']],
            ['CBSE Primary (1-5)', 'fa-school', ['Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5']],
            ['CBSE Middle (6-8)', 'fa-building', ['Class 6', 'Class 7', 'Class 8']],
            ['CBSE Secondary (9-10)', 'fa-graduation-cap', ['Class 9', 'Class 10']],
            ['CBSE Senior Sec. (11-12)', 'fa-user-graduate', ['Class 11', 'Class 12']],
        ];

        $subjectGroups = [
            ['CBSE Primary', 'fa-school', ['English', 'Hindi', 'Mathematics', 'EVS (Environmental Studies)', 'General Knowledge', 'Computer Science', 'Physical Education', 'Art & Craft', 'Moral Science']],
            ['CBSE Middle School', 'fa-building', ['English', 'Hindi', 'Mathematics', 'Science', 'Social Science', 'Sanskrit', 'Computer Science', 'Physical Education', 'Art Education']],
            ['CBSE Secondary (9-10)', 'fa-graduation-cap', ['English', 'Hindi', 'Mathematics', 'Science', 'Social Science', 'Information Technology', 'Physical Education', 'Sanskrit']],
            ['CBSE Science (11-12)', 'fa-flask', ['English', 'Physics', 'Chemistry', 'Mathematics', 'Biology', 'Computer Science', 'Physical Education', 'Hindi']],
            ['CBSE Commerce (11-12)', 'fa-chart-line', ['English', 'Accountancy', 'Business Studies', 'Economics', 'Mathematics', 'Informatics Practices', 'Physical Education']],
            ['CBSE Humanities (11-12)', 'fa-book', ['English', 'History', 'Political Science', 'Geography', 'Economics', 'Psychology', 'Hindi', 'Physical Education']],
        ];

        $items = [];

        foreach ($classGroups as [$label, $icon, $classes]) {
            $items[] = [
                'type'    => OnboardingTemplateItem::TYPE_CLASS_GROUP,
                'label'   => $label,
                'icon'    => $icon,
                'payload' => ['classes' => $classes, 'sections' => ['A']],
            ];
        }

        foreach ($subjectGroups as [$label, $icon, $subjects]) {
            $items[] = [
                'type'    => OnboardingTemplateItem::TYPE_SUBJECT_GROUP,
                'label'   => $label,
                'icon'    => $icon,
                'payload' => ['type' => 'compulsory', 'subjects' => $subjects],
            ];
        }

        $items[] = [
            'type'    => OnboardingTemplateItem::TYPE_GRADE_SCALE,
            'label'   => 'CBSE 10-Point Scale',
            'icon'    => 'fa-star',
            'payload' => ['bands' => [
                ['name' => 'A1', 'min' => 91, 'max' => 100],
                ['name' => 'A2', 'min' => 81, 'max' => 90],
                ['name' => 'B1', 'min' => 71, 'max' => 80],
                ['name' => 'B2', 'min' => 61, 'max' => 70],
                ['name' => 'C1', 'min' => 51, 'max' => 60],
                ['name' => 'C2', 'min' => 41, 'max' => 50],
                ['name' => 'D', 'min' => 33, 'max' => 40],
                ['name' => 'E', 'min' => 0, 'max' => 32],
            ]],
        ];

        $items[] = [
            'type'    => OnboardingTemplateItem::TYPE_FEE_TYPE,
            'label'   => 'Common Fees',
            'icon'    => 'fa-money-bill',
            'payload' => ['types' => ['Tuition Fee', 'Admission Fee', 'Examination Fee', 'Transport Fee', 'Library Fee', 'Computer Lab Fee']],
        ];

        return $items;
    }
}
