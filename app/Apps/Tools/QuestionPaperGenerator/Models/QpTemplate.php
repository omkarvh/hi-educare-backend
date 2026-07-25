<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Models;

use Illuminate\Database\Eloquent\Model;

class QpTemplate extends Model
{
    protected $table = 'apps_qp_templates';

    protected $fillable = [
        'school_id',
        'name',
        'style_type',
        'config',
        'preview_image',
        'is_default',
    ];

    protected $casts = [
        'config'     => 'array',
        'is_default' => 'boolean',
    ];

    /**
     * Get a specific config value using dot notation.
     *
     * @param string $key     e.g. 'cover_page.show'
     * @param mixed  $default
     */
    public function getConfigValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }
}
