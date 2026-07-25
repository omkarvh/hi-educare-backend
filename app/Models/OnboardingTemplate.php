<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Platform-global onboarding/preseed template managed by SuperAdmin.
 *
 * Deliberately does NOT use BelongsToSchool — these rows belong to the platform,
 * not a tenant, and are written only from the SuperAdmin area.
 *
 * @see \App\Services\Onboarding\SchoolProvisioningService
 * @see docs/dynamic-onboarding-templates-plan.md
 */
class OnboardingTemplate extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'country_code',
        'board',
        'description',
        'is_active',
        'is_default',
        'sort_order',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OnboardingTemplateItem::class)->orderBy('sort_order');
    }

    public function itemsOfType(string $type): HasMany
    {
        return $this->items()->where('type', $type);
    }

    /** Only active templates. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Templates offered to a school in the given region: region-specific matches
     * for $countryCode PLUS global (NULL country_code) templates.
     */
    public function scopeForCountry(Builder $query, ?string $countryCode): Builder
    {
        return $query->where(function (Builder $q) use ($countryCode) {
            $q->whereNull('country_code');
            if ($countryCode) {
                $q->orWhere('country_code', $countryCode);
            }
        });
    }
}
