<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Difficulty levels
    |--------------------------------------------------------------------------
    |
    | The single source of truth for the difficulty band set. Read it through
    | App\Services\OnlineExam\DifficultyRegistry — never hard-code 'easy' /
    | 'medium' / 'hard' anywhere else, because a school may replace this set
    | with its own (a 5-band scale is common for competitive-exam coaching).
    |
    |   ordinal  the rung this band occupies on the adaptive ladder; must be
    |            unique and contiguous from 1 upward.
    |   weight   the multiplier applied to an exam's base marks when
    |            ExamSettings.marks_mode = 'auto' (base 1 → 1 / 2 / 4 marks).
    |   color    a tpl-theme accent key used by the bank + result chips.
    |
    | Per-school overrides live in the school settings JSON under the
    | 'online_exam.difficulty_levels' key and are merged over this default.
    */

    'difficulty_levels' => [
        'easy' => [
            'label'   => 'Easy',
            'ordinal' => 1,
            'weight'  => 1.0,
            'color'   => 'emerald',
        ],
        'medium' => [
            'label'   => 'Medium',
            'ordinal' => 2,
            'weight'  => 2.0,
            'color'   => 'amber',
        ],
        'hard' => [
            'label'   => 'Hard',
            'ordinal' => 3,
            'weight'  => 4.0,
            'color'   => 'rose',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Calibration (P3 — the columns are written in P0 so no later migration is
    | needed on a table that will by then hold every question in the system)
    |--------------------------------------------------------------------------
    |
    | min_attempts  below this many graded attempts a question stays
    |               'insufficient_data' and no verdict is offered.
    | band_tolerance  how far the observed p-value may sit from the tagged
    |               band's expected range before we suggest a re-tag.
    | suspect_discrimination  a discrimination index strictly BELOW this flags
    |               the question as suspect — negative discrimination almost
    |               always means a wrong answer key or an ambiguous stem. Kept at
    |               0.0 so only a genuine inversion trips it; an item everyone
    |               gets right sits at exactly 0 (a ceiling effect), not suspect.
    */

    'calibration' => [
        'min_attempts'           => 30,
        'band_tolerance'         => 0.15,
        'suspect_discrimination' => 0.0,
    ],

    /*
    |--------------------------------------------------------------------------
    | Grading defaults
    |--------------------------------------------------------------------------
    |
    | Per-exam settings override these; per-question values override both.
    | negative_ratio is a fraction of the question's own marks (0.25 is the
    | familiar JEE convention) and only applies when an exam turns negative
    | marking on.
    */

    'grading' => [
        'negative_ratio'         => 0.25,
        'mcq_multi_partial'      => true,
        'fill_blanks_partial'    => true,
        'short_answer_ignore_case' => true,
        'short_answer_trim'      => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Attempt defaults
    |--------------------------------------------------------------------------
    |
    | submit_grace_seconds mirrors the 15s grace the legacy controller allowed
    | for a submit that leaves the browser just as the timer expires.
    */

    'attempts' => [
        'submit_grace_seconds' => 15,
        'default_max_attempts' => 1,
    ],

];
