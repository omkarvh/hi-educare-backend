<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QpOption extends Model
{
    protected $table = 'apps_qp_options';
    public $timestamps = false;

    protected $fillable = [
        'question_id',
        'option_key',
        'option_text_en',
        'option_text_hi',
        'is_correct',
        'sort_order',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'sort_order'  => 'integer',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(QpQuestion::class, 'question_id');
    }
}
