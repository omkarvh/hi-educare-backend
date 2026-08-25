<?php

namespace App\Services\Compliance\Rules;

use Illuminate\Database\Eloquent\Model;

/** Flags students with no social category assigned (required for UDISE). */
class MissingCategoryRule extends BaseRule
{
    public function key(): string
    {
        return 'missing_category';
    }

    public function label(): string
    {
        return 'Missing social category';
    }

    public function appliesTo(): string
    {
        return 'student';
    }

    public function check(Model $record, array $ctx): ?string
    {
        return empty($record->student_category_id) ? 'Social category is not assigned.' : null;
    }
}
