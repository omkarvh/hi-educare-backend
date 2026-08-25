<?php

namespace App\Services\Survey;

/**
 * The built-in survey template catalogue (P4). Templates ship in code — no
 * per-school seeding — so every school gets the same starting points and adding
 * one is a single array entry here.
 *
 * Each template is self-describing: metadata + a list of question definitions in
 * the same simple shape the builder uses (type, prompt, required, choices, scale).
 * SurveyTemplateController turns a chosen template into an editable draft survey.
 */
class SurveyTemplateLibrary
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return [
            [
                'key'           => 'parent_satisfaction',
                'name'          => 'Parent Satisfaction',
                'description'   => 'How happy are parents with teaching, communication and facilities. Great as a recurring termly pulse.',
                'icon'          => 'fas fa-heart',
                'kind'          => 'feedback_form',
                'is_anonymous'  => false,
                'audience'      => 'internal',
                'suggested_roles' => ['parent'],
                'questions'     => [
                    ['type' => 'rating', 'prompt' => 'Overall, how satisfied are you with the school?', 'required' => true, 'min' => 1, 'max' => 5],
                    ['type' => 'rating', 'prompt' => 'How satisfied are you with the quality of teaching?', 'required' => true, 'min' => 1, 'max' => 5],
                    ['type' => 'rating', 'prompt' => 'How satisfied are you with communication from the school?', 'required' => true, 'min' => 1, 'max' => 5],
                    ['type' => 'rating', 'prompt' => 'How likely are you to recommend the school to other parents?', 'required' => true, 'min' => 0, 'max' => 10],
                    ['type' => 'long_text', 'prompt' => 'What is one thing we could do better?'],
                ],
            ],
            [
                'key'           => 'teacher_evaluation',
                'name'          => 'Teacher Evaluation',
                'description'   => 'Structured feedback on a teacher’s clarity, engagement and support. Usually run anonymously.',
                'icon'          => 'fas fa-chalkboard-teacher',
                'kind'          => 'survey',
                'is_anonymous'  => true,
                'audience'      => 'internal',
                'suggested_roles' => ['student'],
                'questions'     => [
                    ['type' => 'rating', 'prompt' => 'The teacher explains topics clearly.', 'required' => true, 'min' => 1, 'max' => 5],
                    ['type' => 'rating', 'prompt' => 'The teacher makes lessons engaging.', 'required' => true, 'min' => 1, 'max' => 5],
                    ['type' => 'rating', 'prompt' => 'The teacher is approachable and helpful.', 'required' => true, 'min' => 1, 'max' => 5],
                    ['type' => 'single_choice', 'prompt' => 'How is the pace of the class?', 'choices' => ['Too slow', 'Just right', 'Too fast']],
                    ['type' => 'long_text', 'prompt' => 'Any suggestions for this teacher?'],
                ],
            ],
            [
                'key'           => 'event_feedback',
                'name'          => 'Event Feedback',
                'description'   => 'Quick post-event feedback — sports day, annual function, PTM. Share as a public link too.',
                'icon'          => 'fas fa-calendar-check',
                'kind'          => 'survey',
                'is_anonymous'  => false,
                'audience'      => 'internal',
                'suggested_roles' => [],
                'questions'     => [
                    ['type' => 'rating', 'prompt' => 'How would you rate the event overall?', 'required' => true, 'min' => 1, 'max' => 5],
                    ['type' => 'single_choice', 'prompt' => 'How was the organisation?', 'choices' => ['Excellent', 'Good', 'Average', 'Poor']],
                    ['type' => 'yes_no', 'prompt' => 'Would you attend a similar event again?', 'required' => true],
                    ['type' => 'long_text', 'prompt' => 'What did you enjoy most, and what could improve?'],
                ],
            ],
            [
                'key'           => 'nps',
                'name'          => 'Net Promoter (NPS)',
                'description'   => 'The classic one-number loyalty pulse: “How likely are you to recommend us?” plus a reason.',
                'icon'          => 'fas fa-star-half-alt',
                'kind'          => 'poll',
                'is_anonymous'  => false,
                'audience'      => 'internal',
                'suggested_roles' => ['parent'],
                'questions'     => [
                    ['type' => 'rating', 'prompt' => 'How likely are you to recommend our school to a friend or colleague?', 'required' => true, 'min' => 0, 'max' => 10],
                    ['type' => 'long_text', 'prompt' => 'What is the main reason for your score?'],
                ],
            ],
            [
                'key'           => 'student_wellbeing',
                'name'          => 'Student Wellbeing Check',
                'description'   => 'A gentle anonymous check-in on how students are feeling at school.',
                'icon'          => 'fas fa-hand-holding-heart',
                'kind'          => 'feedback_form',
                'is_anonymous'  => true,
                'audience'      => 'internal',
                'suggested_roles' => ['student'],
                'questions'     => [
                    ['type' => 'rating', 'prompt' => 'How happy do you feel at school this week?', 'required' => true, 'min' => 1, 'max' => 5],
                    ['type' => 'yes_no', 'prompt' => 'Do you feel you have an adult at school you can talk to?', 'required' => true],
                    ['type' => 'yes_no', 'prompt' => 'Do you feel safe at school?', 'required' => true],
                    ['type' => 'long_text', 'prompt' => 'Is there anything you would like to tell us? (optional)'],
                ],
            ],
            [
                'key'           => 'suggestion_box',
                'name'          => 'Suggestion Box',
                'description'   => 'An always-open anonymous channel for ideas and concerns from anyone.',
                'icon'          => 'fas fa-lightbulb',
                'kind'          => 'survey',
                'is_anonymous'  => true,
                'audience'      => 'internal',
                'suggested_roles' => [],
                'questions'     => [
                    ['type' => 'single_choice', 'prompt' => 'What is this about?', 'choices' => ['A suggestion', 'A concern', 'A compliment', 'Something else']],
                    ['type' => 'long_text', 'prompt' => 'Tell us more', 'required' => true],
                ],
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function find(string $key): ?array
    {
        foreach (self::all() as $template) {
            if ($template['key'] === $key) {
                return $template;
            }
        }

        return null;
    }
}
