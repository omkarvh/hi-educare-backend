<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SitemapConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_type',
        'label',
        'is_enabled',
        'url_prefix',
        'priority',
        'frequency',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'priority' => 'decimal:1',
    ];

    /**
     * Valid frequency options for sitemaps.
     *
     * @return array<string, string>
     */
    public static function frequencyOptions(): array
    {
        return [
            'always'  => 'Always',
            'hourly'  => 'Hourly',
            'daily'   => 'Daily',
            'weekly'  => 'Weekly',
            'monthly' => 'Monthly',
            'yearly'  => 'Yearly',
            'never'   => 'Never',
        ];
    }

    /**
     * Priority options for sitemap.
     *
     * @return array<string, string>
     */
    public static function priorityOptions(): array
    {
        $options = [];
        for ($i = 10; $i >= 1; $i--) {
            $val = number_format($i / 10, 1);
            $options[$val] = $val;
        }
        return $options;
    }
}
