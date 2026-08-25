<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A question's placement on a paper.
 *
 * This started life as an id-less pivot; the deployed table has since gained a
 * primary key (which its migration never declared). Promoting it to a real
 * model is what allows a question to be worth different marks in different
 * papers without editing the shared bank row.
 *
 * `marks` / `negative_marks` are NULL by default and mean "inherit from the
 * bank". Only a deliberate override stores a value, so raising a question's
 * marks in the bank still propagates to every paper that did not override it.
 */
class OnlineExamQuestion extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'online_exam_questions';

    protected $fillable = [
        'school_id',
        'online_exam_id',
        'online_exam_section_id',
        'question_bank_id',
        'position',
        'marks',
        'negative_marks',
    ];

    protected $casts = [
        'position'       => 'integer',
        'marks'          => 'float',
        'negative_marks' => 'float',
    ];

    public function exam()
    {
        return $this->belongsTo(OnlineExam::class, 'online_exam_id');
    }

    public function question()
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }

    public function section()
    {
        return $this->belongsTo(OnlineExamSection::class, 'online_exam_section_id');
    }

    /** Effective marks: the per-paper override, else the bank's own value. */
    public function effectiveMarks(?QuestionBank $question = null): float
    {
        if ($this->marks !== null) {
            return (float) $this->marks;
        }

        return (float) (($question ?? $this->question)?->marks ?? 0);
    }

    /** Effective penalty, before the exam's negative-marking toggle is applied. */
    public function effectiveNegativeMarks(?QuestionBank $question = null): float
    {
        if ($this->negative_marks !== null) {
            return (float) $this->negative_marks;
        }

        return (float) (($question ?? $this->question)?->negative_marks ?? 0);
    }
}
