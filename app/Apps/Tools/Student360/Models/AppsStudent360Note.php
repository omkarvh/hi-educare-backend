<?php

declare(strict_types=1);

namespace App\Apps\Tools\Student360\Models;

use App\Models\Student;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AppsStudent360Note — a staff observation pinned to a student.
 *
 * App-owned data (apps_student360_notes). BelongsToSchool auto-scopes every
 * query to the current tenant and stamps school_id on create.
 */
class AppsStudent360Note extends Model
{
    use BelongsToSchool;

    protected $table = 'apps_student360_notes';

    protected $fillable = [
        'school_id',
        'student_id',
        'author_user_id',
        'body',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
