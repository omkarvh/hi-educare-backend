<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionBank extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id', 'subject_id', 'school_class_id', 'question',
        'options', 'correct_answer', 'marks'
    ];

    protected $casts = [
        'options' => 'array', // Automatically encode/decode the JSON options
    ];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * Get the options in a shuffled order for exam-taking only.
     * Use this method explicitly when serving questions to students.
     */
    public function getShuffledOptions(): array
    {
        $options = $this->options;
        $keys = array_keys($options);
        shuffle($keys);
        $shuffled = [];
        foreach ($keys as $key) {
            $shuffled[$key] = $options[$key];
        }
        return $shuffled;
    }
}