<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite;

use App\Models\Notice;
use App\Models\School;

/**
 * Resolves the notice (if any) that should pop up on a school's public
 * website. Reuses the existing notices.is_popup / popup_expires_at flags the
 * school panel already writes — the same pair the parent app reads via
 * /api/v1/parent/notices/popup — so a school ticks "show as popup" once and it
 * works on the app and the website alike.
 */
class PopupNotice
{
    /**
     * The newest live popup notice for this school's public site, or null.
     *
     * Deliberately narrower than the public notices listing: only
     * recipient_type 'all' (Entire School) surfaces here. 'staff', 'parents'
     * and 'class' notices are internal audiences and must not be shoved in
     * front of anonymous visitors.
     */
    public static function forSchool(School $school): ?Notice
    {
        return Notice::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_popup', true)
            ->where('recipient_type', 'all')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('popup_expires_at')->orWhere('popup_expires_at', '>=', now()))
            ->orderByDesc('published_at')
            ->first();
    }
}
