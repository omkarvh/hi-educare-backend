<?php

namespace App\Services\Lead;

use App\Models\Lead\LeadPipelineStage;
use App\Models\Lead\LeadSource;

/**
 * Canonical default lead sources + pipeline stages for a school.
 *
 * Idempotent: safe to call repeatedly (firstOrCreate keyed on school_id + slug).
 * Called by the Phase-0 backfill migration for existing schools, and lazily the
 * first time the Lead module resolves stages/sources for a school that has none
 * (covers newly-provisioned schools without coupling to every creation path).
 */
class LeadDefaults
{
    /** @return array<int, array{name:string, slug:string, category:string}> */
    public static function sourceDefaults(): array
    {
        return [
            ['name' => 'Walk-in',            'slug' => 'walk-in',      'category' => 'walk_in'],
            ['name' => 'Website',            'slug' => 'website',      'category' => 'website'],
            ['name' => 'Referral',           'slug' => 'referral',     'category' => 'referral'],
            ['name' => 'Sibling / Existing', 'slug' => 'sibling',      'category' => 'sibling'],
            ['name' => 'Social Media',       'slug' => 'social-media', 'category' => 'social'],
            ['name' => 'Google / Search',    'slug' => 'search',       'category' => 'search'],
            ['name' => 'Newspaper / Print',  'slug' => 'print',        'category' => 'print'],
            ['name' => 'Event / Fair',       'slug' => 'event',        'category' => 'event'],
            ['name' => 'Agent',              'slug' => 'agent',        'category' => 'agent'],
            ['name' => 'Other',              'slug' => 'other',        'category' => 'other'],
        ];
    }

    /** @return array<int, array{name:string, slug:string, kind:string, color:string}> */
    public static function stageDefaults(): array
    {
        return [
            ['name' => 'New Enquiry',            'slug' => 'new-enquiry',    'kind' => LeadPipelineStage::KIND_LEAD,        'color' => '#64748b'],
            ['name' => 'Contacted / Qualified',  'slug' => 'contacted',      'kind' => LeadPipelineStage::KIND_CONTACT,     'color' => '#0ea5e9'],
            ['name' => 'Application Received',    'slug' => 'application',    'kind' => LeadPipelineStage::KIND_APPLICATION, 'color' => '#6366f1'],
            ['name' => 'Document Verification',   'slug' => 'documents',      'kind' => LeadPipelineStage::KIND_DOCUMENTS,   'color' => '#8b5cf6'],
            ['name' => 'Entrance Test',           'slug' => 'entrance',       'kind' => LeadPipelineStage::KIND_ENTRANCE,    'color' => '#f59e0b'],
            ['name' => 'Counselling / Interview', 'slug' => 'counselling',    'kind' => LeadPipelineStage::KIND_COUNSELLING, 'color' => '#ec4899'],
            ['name' => 'Offer / Selected',        'slug' => 'offer',          'kind' => LeadPipelineStage::KIND_OFFER,       'color' => '#14b8a6'],
            ['name' => 'Enrolled',                'slug' => 'enrolled',       'kind' => LeadPipelineStage::KIND_WON,         'color' => '#22c55e'],
            ['name' => 'Lost / Rejected',         'slug' => 'lost',           'kind' => LeadPipelineStage::KIND_LOST,        'color' => '#ef4444'],
        ];
    }

    /**
     * Ensure a school has the default sources + pipeline stages. Idempotent.
     */
    public static function ensureForSchool(int $schoolId): void
    {
        foreach (self::sourceDefaults() as $i => $source) {
            LeadSource::firstOrCreate(
                ['school_id' => $schoolId, 'slug' => $source['slug']],
                [
                    'name' => $source['name'],
                    'category' => $source['category'],
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }

        foreach (self::stageDefaults() as $i => $stage) {
            LeadPipelineStage::firstOrCreate(
                ['school_id' => $schoolId, 'slug' => $stage['slug']],
                [
                    'name' => $stage['name'],
                    'kind' => $stage['kind'],
                    'color' => $stage['color'],
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
