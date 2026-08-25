<?php
namespace App\Models;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Subject extends Model
{
    use HasFactory, BelongsToSchool;
    protected $fillable = ['name', 'subject_code', 'school_id', 'type', 'elective_group_name', 'applicable_class_ids'];

    protected $casts = [
        // Optional list of school_class ids this subject is offered in.
        // Empty/null means "available to all classes" (see the migration).
        'applicable_class_ids' => 'array',
    ];

    /**
     * Whether this subject should be offered to the given class on the
     * Assign Subjects grid. Empty targeting = available to every class.
     */
    public function appliesToClass($classId): bool
    {
        $ids = $this->applicable_class_ids;

        if (empty($ids)) {
            return true;
        }

        return in_array((int) $classId, array_map('intval', $ids), true);
    }

    /**
     * Which class ids each subject is offered in, combining the two signals
     * the app actually uses: the `class_subject` pivot (the primary link) and
     * the `applicable_class_ids` targeting overlay. A subject with neither is
     * global — offered to every class — and maps to an empty array.
     *
     * This powers "the Subject dropdown follows the Class dropdown" across the
     * exam module, so a teacher working on one class never scrolls past every
     * other class's subjects. Scoped to the current school (subject ids are).
     *
     * @return array<int, int[]>  subject_id => [class_id, ...]  ([] = all classes)
     */
    public static function classMembershipMap(): array
    {
        $subjectIds = static::query()->pluck('id');

        // Every subject starts global; the two signals below add class links.
        $map = $subjectIds->mapWithKeys(fn ($id) => [(int) $id => []])->all();

        // Primary link: the class_subject pivot. It carries no school column,
        // so constrain it by this school's subject ids (which are scoped).
        DB::table('class_subject')
            ->whereIn('subject_id', $subjectIds)
            ->get(['subject_id', 'school_class_id'])
            ->each(function ($row) use (&$map) {
                $map[(int) $row->subject_id][] = (int) $row->school_class_id;
            });

        // Overlay: explicit applicable_class_ids targeting.
        static::query()->get(['id', 'applicable_class_ids'])
            ->each(function ($subject) use (&$map) {
                foreach ((array) $subject->applicable_class_ids as $classId) {
                    $map[(int) $subject->id][] = (int) $classId;
                }
            });

        return array_map(fn ($ids) => array_values(array_unique($ids)), $map);
    }

    // Scopes to easily filter Compulsory vs Elective
    public function scopeCompulsory($query)
    {
        return $query->where('type', 'compulsory');
    }

    public function scopeElective($query)
    {
        return $query->where('type', 'elective');
    }

    public function assignedSections()
    {
        return $this->belongsToMany(Section::class, 'section_subject_staff');
    }

    public function assignedTeachers()
    {
        return $this->belongsToMany(Staff::class, 'section_subject_staff');
    }
    public function schoolClasses()
    {
        return $this->belongsToMany(SchoolClass::class, 'class_subject');
    }

    public function syllabuses()
    {
        return $this->hasMany(Syllabus::class);
    }    

}

